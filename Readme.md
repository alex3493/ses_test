# 🐳 Sesame test

## Description

This is a complete stack for running Symfony 7 in Docker containers using docker-compose tool.

It is composed of 4 containers:

- `nginx` - acting as web server.
- `php` - the PHP-FPM container with the 8.3 version of PHP.
- `db` - MySQL database container with MySQL 8.0 image.
- `mercure-hub` - Mercure Hub.

This project follows Hexagonal architecture principles.

We implement a super-basic CRUD for *User* and *WorkEntity* entities with user authentication and authorization.

## Project structure

All controller entry points are located in `src/EntryPoint/Http/Controllers` folder. With the lack
of [Open API docs](#openapi-docs) this is the only way to explore API endpoints. :(

Modules:

- `Shared` - classes designed for general use.
- `User` - classes related to user and authentication.
- `WorkEntity` - classes related to work entity management.

This is a pure **API** application.

We support two authentication methods:

- Mobile application, providing user authentication via **auth tokens** (similar to Laravel Sanctum auth tokens).
  A new token is generated after each successful registration or login. Client app should store this token in secure
  area and use it for all subsequent requests.
- Single page web application, providing user authentication via **JWT** with **token refresh** support. Client browser
  should store provided tokens in local storage and use them for all subsequent requests.

We support two types of users: **admin** user and **regular** user.

Depending on the authentication mode all subsequent requests should use one of these route patterns:

- `^/api/app/` - Auth token (mobile app), regular users
- `^/api/web/` - JWT (browser), regular users
- `^/api/admin/` - JWT (browser), endpoints for admin users only

**Account actions (auth token):**

- User can register. If registration is successful user is automatically logged in on a device used for registration.
- User can log in on multiple devices. Each registered device is associated with its own token that should be used to
  access protected pages.
- User can log out from a given device.
- User can log out from all devices.
- User can change password.
- User can update profile (name).
- User can delete her account.

**Account actions (JWT):**

- User can register.
- User can log in. Each login generates token (JWT) and refresh token. JWT should be used to access protected pages.
  Refresh token will authorize new JWT generation when the current one expires.
- User can log out.
- User can change password.
- User can update profile (name).
- User can delete her account.

**User actions for administrator (JWT):**

- Admin can create user.
- Admin can edit all user data, including email and password.
- Admin can soft-delete user. When a user is soft-deleted all related work entities are also soft-deleted.
- Admin can force-delete user (remove from DB).

**Work Entity actions**

- Regular user can open work entity. This action creates a new record with empty `endDate`.
- Regular user can close work entity. This action updates the latest work entity setting `endDate` to `now`.
- Regular user can list her own work entities. By default, they are sorted by `startDate DESC`.
- Admin can soft-delete any work entity.
- Admin can force-delete any work entity (remove from DB).

We do a simple validation to guarantee that the same user cannot have more than one open work entity and work entities
never overlap. Only one action type (open or close) is allowed at each moment:

- If a user has no work entities or the most recent work entity is closed (endDate not NULL), only open action is
  allowed.
- If the most recent work entity is open (endDate is NULL), only close action is allowed.

We also maintain a history log of all changes in work entities. We store it in a dedicated DB table where each record
contains the action (`open`, `close` or `delete`) and a snapshot of work entity state at the moment of each action.

We leverage Symfony Mercure (SSE) to implement real-time updates for all connected UI clients. Whenever a work entity is
created, updated or deleted we publish a Mercure update, so that all clients can update their views in real time.

## Installation

1. Clone this repo.
2. Go inside `./docker` folder and run `docker compose up --pull always --wait -d` to start containers.

*Note: `docker compose up` does some heavy lifting during `php` container start (composer install, migrations if need
be, etc. - see `entrypoint.sh`) and it may take some time, especially on slow systems. Please, wait for a while or
check `php` container logs to make sure that all start up tasks are finished.*

- To stop containers run `docker compose down --remove-orphans`.
- To rebuild run `docker compose build` or `docker compose build --no-cache` (just to make sure).

## How to test

**Console commands should be executed inside `php` container.**

Run `docker exec -it ses_php bash` or use your favourite Docker desktop application `php` container Exec tab.

Run tests: `#php ./vendor/bin/phpunit`.

By default, we use blazing-fast Sqlite in-memory database for testing (.env.test):

```
# Create .env.test.local file in project root and override DATABASE_URL for testing against MySQL database.
# DATABASE_URL=mysql://root:root@host.docker.internal:3306/symfony?serverVersion=8.0.33

DATABASE_URL="sqlite:///:memory:"
```

However, you can easily switch to MySQL database for testing:

- Create .env.test.local file in project root
- Add `DATABASE_URL=mysql://root:root@host.docker.internal:3306/symfony?serverVersion=8.0.33` setting to override
  default Sqlite option.

A default Admin user is created when you run docker containers for the first time.
You can use the following credentials right away:

- email: admin@sesame.com
- password: password

You can create more users running console command: `#php bin/console app:add-user`. Remember that console
commands should be executed inside docker `php` container.

You can also test real requests using Postman or similar soft. Send all requests to http://localhost/api routes, e.g.
POST http://localhost/api/app/login with `{"email":"admin@sesame.com","password":"password"}` body and `Accept` and
`Content-Type` headers set to `application/json` to get login response with `token`. Then you can use this token to
authorize requests: send it in `Authorization` header like `Bearer _token_from_previous_response_`, e.g.
GET http://localhost/api/app/dashboard with `Authorization` header set
to `Bearer c12ce37fa2826b37d2d6e7a1e93028734d18fd8fc50c7db1227e30115ac12f4e`.

## Approaches

Each module is divided into three layers: domain, application and infrastructure. Shared module contains code that is
designed for application-wide use.

Domain layer defines entity classes and contracts (interfaces) that are used for dependency injection in outer layers.

On the other side, the outer infrastructure layer defines implementation: event handlers, services and
persistence-related code.

Application layer that goes between domain and infrastructure defines the logic that connects domain and implementation.

In different modules we use slightly different approaches.

### User module

We implement use case approach where each action folder contains three classes:

- ActionRequest
- ActionUseCase
- ActionResponse

### Work Entity module

Here we follow CQRS pattern and depending on action type (Command or Query) we have the following classes in action
folder:

- ActionCommand or ActionQuery
- ActionCommandHandler or ActionQueryHandler
- ActionCommandResponse (optional) or ActionQueryResponse

We have set up command and query buses using Symfony Messenger.

Queries are always executed in sync mode because we expect return value.

On the other hand, commands can be run both in sync and async (deferred, dispatched through messenger transport) modes.
We support commands that return a value, but it's not mandatory (obviously enough in async mode we simply cannot return
result values).

We define special interfaces and implement them in message, command and query classes, so that we can easily set up
messenger routing, e.g.:

```
    routing:
      # Route your messages to the transports
      'App\Modules\Shared\Domain\Message\AsyncMessageInterface': async
      'App\Modules\Shared\Domain\Bus\Command\Command': sync
      'App\Modules\Shared\Domain\Bus\Command\AsyncCommand': async
      'App\Modules\Shared\Domain\Bus\Query\Query': sync
      'App\Modules\Shared\Domain\Event\AsyncDomainEventInterface': async
```

### Use case vs CQRS

At the first glance use case and CQRS patterns look similar. ActionCommand / ActionQuery and ActionRequest are simple
DTO that deliver request data to _use case_ or _command handler_. ActionsResponse and QueryResponse are simple classes
that deliver action result (if any) to _controller_. ActionCommandHandler and ActionQueryHandler classes are doing main
work - call service to perform required actions.

However, there are important differences:

- Imagine that we have a service layer between _use case_ and _repository_ (along with service interface). For a small
  project it's not an issue, but if query-related (read) stuff needs dozens of methods to query DB using different
  joins and filters, they would be still mixed with write actions. This will result in a huge file being hard to read
  and maintain.
- Action command can be deferred (async). We can achieve the same effect with _use case_ approach running use case
  in background (async event). Using CQRS command pattern we can make the command **asynchronous itself**, so we can
  avoid extra layer of complexity. We use this approach
  in `\App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand`
- Messenger routing is flexible and doesn't require global settings, i.e. all commands should run async or vice versa.
  For simple commands and those that should produce a result (easy to consume in frontend) we are fine to run
  synchronously. For time-consuming commands we can make them async, just changing their interface and adding this
  config to messenger routing.

### Domain events

In domain layer we also use Domain events. Look at `\App\Modules\Shared\Domain\Event\DomainEventAwareEntity` and
`\App\Modules\Shared\Domain\Event\DomainEvent` to get the idea.

We make our entities extending DomainEventAwareEntity and get access to `record` and `pullDomainEvents` methods.
Normally we record events in entity class when important things happen. We can record as many events as we need. Later,
usually in service, after we persist updated entity we call `publish($entity->pullDomainEvents())` and all recorded
events are published and erased from entity. Note that we have to
inject `\App\Modules\Shared\Domain\Event\DomainEventPublisherInterface` in all classes that use `publish` method.
See `\App\Modules\Shared\Infrastructure\Event\MessageBusDispatcherDomainEventPublisher` for implementation.

Domain events are a sort of event bag, that the entity will carry travelling through classes during request cycle. We
can record additional events at any moment and if we decide to publish them, `pullDomainEvents()` will get all recorded
messages at once. Of course, if an exception is raised before we get to publish point, no events will be published.

We support both synchronous and deferred domain events.
See `\App\Modules\Shared\Domain\Event\AsyncDomainEventInterface`.

### Exceptions

We have a centralized point where we convert any exception that was raised during request cycle into a json response
that is easily detectable and understandable by any frontend aware of response format.

Have a look at `\App\Modules\Shared\Infrastructure\EventListener\ExceptionListener`.

**Note**: only exceptions raised after we get through the outer Symfony firewall defined in security.yaml (
e.g. `- { path: ^/api/admin/, roles: [ ROLE_ADMIN ] }`) arrive to this listener.

**Also note** that this catch-all listener will not work with exceptions raised in the code executed in background, e.g.
async command and event handlers. There we have to use logging and log monitoring tools.

In exception listener we check that request `Accept` header is set to `application/json` (should always be the case for
a pure REST API, except file download responses, not covered in this project) and then we do our best to provide
informative json response.

We make it compatible with:

- Symfony core Validator exceptions: `ValidationException`
- Custom domain validation exceptions: `FormValidationException`
- Any other exception that extends `DomainException`
- Misc exceptions

Normally we do entity validation right before we are ready to persist it. However, we have another option: make a use
case request object validatable. In some cases it looks easier as we catch input errors earlier.
See `\App\Modules\Shared\Application\ValidatedRequest` and request classes that extend it.

We register exception listener in services.yaml:

```
  App\Modules\Shared\Infrastructure\EventListener\ExceptionListener:
    tags: [ kernel.event_listener ]
```

That said, we can say farewell to try-catch block around each `$response = $commandBus->dispatch($command);`
or `$response = $useCase->run($useCaseRequest);` and get exactly same result!

## TODO

### OpenAPI docs

We should add SwaggerUI container to out docker-compose. This tool is great for API documentation and testing real API
requests (Postman on steroids). We have an example of working Open API docs in
a [demo project](https://github.com/alex3493/greetings-api) I created a couple of months ago.

### ~~Leverage CQRS async commands~~

### _Update: this feature is already implemented._

We have created a DB table where we store work entity history log adding new record every time a work entity is created,
updated or deleted. See [domain events](#domain-events).

E.g. look at `\App\Modules\WorkEntity\Domain\Event\WorkEntityDeletedDomainEvent`. It
implements `AsyncDomainEventInterface` that routes it to async messenger queue. This is fine because we know that
recording history is not an urgent task, and we do not expect that this action returns a result that can be used during
current request cycle.

So far, so good. We are deferring history log entry creation, but we do it in a legacy manner - we just invoke
**synchronous** command handler when **async** message arrives.

What we can do:

- Update WorkEntityDeletedDomainEvent class and do not implement AsyncDomainEventInterface (so it should be dispatched
  synchronously)
- Create a new interface similar to \App\Modules\Shared\Domain\Bus\Command\Command - AsyncCommand
- Update \App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand and make it
  implement AsyncCommand
- Update Messenger routing configuration and add `'App\Modules\Shared\Domain\Bus\Command\AsyncCommand': async`
- Cross fingers and see what happens.

## Final thoughts

This is an HR test project, it contains a mixture of different approaches and may look somewhat chaotic, which
should never happen in real projects IMHO.

However, it should demonstrate my abilities to adapt to team / project coding standards and my openness to learning new
approaches and coding techniques.

Thanks for reading :)















