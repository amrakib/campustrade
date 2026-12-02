# CampusTrade: Class Diagram

**The single class diagram (PlantUML, for submission):** source [class-diagram.puml](class-diagram.puml),
rendered [PNG](media/class-diagram.png) and [SVG](media/class-diagram.svg). It follows the CSE470 lecture
conventions: three-compartment boxes, primitive attribute types, no foreign-key attributes, static members
underlined, abstract names italic, derived attributes marked `/`, and only four relationship kinds
(association, aggregation, composition, generalization). The two Mermaid figures below are an older,
implementation-level view (services, controllers, dependencies) kept for the team.

CSE 470 project: a campus marketplace where students buy, sell and rent items and book peer services
(Laravel 12, MVC). The diagram comes in two figures, so each stays readable:

- **Figure 1, domain classes:** the key entity classes with their attributes, operations, and
  their associations, aggregations and compositions (with multiplicities).
- **Figure 2, inheritance and the service layer:** the inheritance and interface hierarchies,
  the services that hold the main business logic, and the controllers that use them.

Rendered images: [Figure 1](media/class-diagram-1-domain.png), [Figure 2](media/class-diagram-2-architecture.png).

Attribute types follow the database: `decimal` is money in taka (`numeric(10,2)`), `datetime` is a
timestamp with time zone. Enumerations (statuses) are listed in Figure 2.

## Figure 1: Domain classes and relationships

```mermaid
classDiagram
direction LR

class User {
  -int id
  -string name
  -string email
  -string campus
  -string password
  -UserRole role
  -decimal trust_score
  -datetime suspended_at
  -datetime email_verified_at
  +isAdmin() bool
  +hasVerifiedEmail() bool
  +isSuspended() bool
  +campusForEmail(email) string$
  +hasUniversityEmail(email) bool$
  +recalculateTrustScore() void
}

class Category {
  -int id
  -string name
  -string slug
}

class Listing {
  -int id
  -ListingType type
  -string title
  -string description
  -ListingCondition condition
  -decimal price
  -decimal daily_rate
  -decimal deposit_amount
  -string pickup_location
  -ListingStatus status
  -datetime reserved_until
  -datetime expires_at
  +isOwnedBy(User) bool
  +isAvailable() bool
  +hasActiveOrder() bool
  +lockForCheckout(ids) Collection$
  +search(terms) Builder
  +fromCampus(campus) Builder
  +priceBetween(min, max) Builder
  +sorted(sort) Builder
  +priceCeiling() int$
}

class ListingImage {
  -string path
  -int position
  -int focus_x
  -int focus_y
  -int zoom
  +url() string
  +cropStyle() string
}

class ListingView {
  -int view_count
  -datetime last_viewed_at
}

class AdminAction {
  -AdminActionType action
  -string target_type
  -int target_id
  -string note
  -datetime created_at
}

class ListingQuestion {
  -string body
  -string answer
  -datetime answered_at
  +isAnswered() bool
}

class CartItem {
  -int id
  +isAvailable() bool
}

class Payment {
  -string tran_id
  -PaymentPurpose purpose
  -decimal subtotal
  -decimal discount_amount
  -decimal amount
  -PaymentStatus status
  -datetime expires_at
  -datetime paid_at
}

class Coupon {
  -string code
  -DiscountType discount_type
  -decimal discount_value
  -decimal min_order_amount
  -int usage_limit
  -int used_count
  +isUsedUp() bool
}

class Order {
  -string number
  -OrderStatus status
  -decimal subtotal
  -decimal commission_amount
  -string handover_code
  -int handover_attempts
  -datetime completed_at
  -string cancellation_reason
  +transitionTo(OrderStatus, User, note) void
  +hasBeenPlaced() bool
  +isHandoverLocked() bool
}

class OrderItem {
  -string title
  -decimal price
}

class OrderStatusHistory {
  -OrderStatus from_status
  -OrderStatus to_status
  -string note
  -datetime created_at
}

class Meetup {
  -string location
  -datetime scheduled_at
  -MeetupStatus status
}

class Offer {
  -decimal amount
  -decimal counter_amount
  -OfferStatus status
  -datetime expires_at
  +isOpen() bool
  +agreedAmount() decimal
}

class Rental {
  -date start_date
  -date end_date
  -decimal rental_amount
  -decimal deposit_amount
  -RentalStatus status
  +days() int
  +isOverlapViolation(exception) bool$
}

class ServiceSlot {
  -int day_of_week
  -time start_time
  -time end_time
  -bool is_active
}

class ServiceBooking {
  -date session_date
  -decimal price
  -ServiceBookingStatus status
  -string meeting_url
  +canBeCancelled() bool
}

class Conversation {
  -datetime last_message_at
  +hasParticipant(User) bool
}

class Message {
  -string body
  -datetime read_at
}

class Review {
  -int rating
  -string comment
}

class Wallet {
  -decimal balance
}

class WalletTransaction {
  -WalletTransactionType type
  -decimal amount
  -decimal balance_after
}

class PayoutRequest {
  -decimal amount
  -PayoutMethod method
  -PayoutStatus status
}

class Report {
  -ReportReason reason
  -string details
  -ReportStatus status
}

class Wishlist {
  -datetime created_at
}

class WantedRequest {
  -string keywords
  -decimal max_price
  -WantedRequestStatus status
}

%% Selling and browsing
User "1" --> "0..*" Listing : sells
Category "1" o-- "0..*" Listing : groups
Listing "1" *-- "0..5" ListingImage : has photos
Listing "1" *-- "0..*" ListingQuestion : public Q&A
User "1" --> "0..*" ListingQuestion : asks
User "1" *-- "0..*" CartItem : cart
CartItem "0..*" --> "1" Listing : refers to
User "1" --> "0..*" Wishlist : saves
Wishlist "0..*" --> "1" Listing : watches
User "1" --> "0..*" WantedRequest : posts
WantedRequest "0..*" --> "0..1" Category : in
User "1" --> "0..*" ListingView : views
ListingView "0..*" --> "1" Listing : of

%% Buying flow
User "1" --> "0..*" Payment : pays
Payment "0..*" --> "0..1" Coupon : discounted by
Payment "1" o-- "0..*" Order : one per seller
User "1" --> "0..*" Order : buys
User "1" --> "0..*" Order : sells
Order "1" *-- "1..*" OrderItem : contains
Order "1" *-- "1..*" OrderStatusHistory : logs
Order "1" *-- "0..1" Meetup : handed over at
OrderItem "0..*" --> "1" Listing : snapshot of
User "1" --> "0..*" Offer : makes
Offer "0..*" --> "1" Listing : on
OrderItem "0..1" --> "0..1" Offer : priced by

%% Renting and services
User "1" --> "0..*" Rental : rents
Rental "0..*" --> "1" Listing : of
Rental "0..1" --> "0..1" Payment : paid by
Listing "1" *-- "0..*" ServiceSlot : offers
ServiceSlot "1" --> "0..*" ServiceBooking : booked as
User "1" --> "0..*" ServiceBooking : books
ServiceBooking "0..1" --> "0..1" Payment : paid by

%% Trust, messaging, money
Conversation "0..*" --> "1" Listing : about
User "1" --> "0..*" Conversation : takes part
Conversation "1" *-- "0..*" Message : contains
User "1" --> "0..*" Review : writes
Review "0..*" --> "1" Order : reviews
User "1" *-- "0..1" Wallet : owns
Wallet "1" *-- "0..*" WalletTransaction : records
Wallet "1" *-- "0..*" PayoutRequest : withdraws via
User "1" --> "0..*" Report : files
Report "0..*" --> "1" Listing : reports
User "1" --> "0..*" AdminAction : performs (admin)
Report "0..1" o-- "0..*" AdminAction : resolved by
```

## Figure 2: Inheritance, interfaces and the service layer

```mermaid
classDiagram
direction TB

class Model {
  <<abstract>>
  +save() bool
  +delete() bool
  +refresh() Model
}
Model <|-- User
Model <|-- Listing
Model <|-- Order
Model <|-- Payment
Model <|-- Rental
Model <|-- Review
Model <|-- Wallet

class PaymentGateway {
  <<interface>>
  +start(Payment, User) string
  +validate(valId) array
}
class SslcommerzGateway {
  +start(Payment, User) string
  +validate(valId) array
}
class FakeGateway {
  +start(Payment, User) string
  +validate(valId) array
}
PaymentGateway <|.. SslcommerzGateway
PaymentGateway <|.. FakeGateway

class CartService {
  +add(User, Listing) CartItem
  +remove(CartItem) void
  +count(User) int
  +summary(User) CartSummary
}
class CartSummary {
  +Collection groups
  +int total
  +int itemCount
  +isEmpty() bool
  +poisha(decimal) int$
  +money(int) string$
}
class CheckoutService {
  +start(User, listingIds, expectedTotal) Payment
  +createOrders(Payment, User, listings) Collection
  +cancel(Payment, PaymentStatus, note) bool
  +releaseExpired() int
}
class PaymentCallbackService {
  -PaymentGateway gateway
  -CheckoutService checkout
  +handle(tranId, outcome, payload) Payment
}
CartService ..> CartSummary : creates
CheckoutService ..> Order : creates
CheckoutService ..> Listing : locks and reserves
PaymentCallbackService --> PaymentGateway : validates with
PaymentCallbackService --> CheckoutService : uses

class OrderService {
  +confirm(Order, User) Order
  +markHandedOver(Order, User) Order
  +cancel(Order, User, reason) Order
  +completeByBuyer(Order, User) Order
  +autoComplete() int
}
class OrderPolicy {
  +view(User, Order) bool
  +confirm(User, Order) bool
  +handOver(User, Order) bool
  +cancel(User, Order) bool
  +complete(User, Order) bool
}
class OrderStatusChanged {
  <<event>>
  +Order order
  +OrderStatus from
}
OrderService ..> OrderPolicy : re-checks on the locked row
OrderService ..> Order : moves through transitionTo
Order ..> OrderStatusChanged : fires after commit
Order ..> OrderStatus : moves through

class ListingService {
  +create(User, data, photos, layout) Listing
  +update(Listing, User, data, removeIds, photos, layout) Listing
  +withdraw(Listing, User) Listing
  +republish(Listing, User) Listing
  +markSold(Listing, User) Listing
  +delete(Listing, User) void
}
class ListingPolicy {
  +view(User, Listing) bool
  +create(User) bool
  +update(User, Listing) bool
  +withdraw(User, Listing) bool
  +republish(User, Listing) bool
  +markSold(User, Listing) bool
  +delete(User, Listing) bool
}
class ListingQuestionPolicy {
  +ask(User, Listing) bool
  +answer(User, ListingQuestion) bool
  +delete(User, ListingQuestion) bool
}
ListingService ..> ListingPolicy : re-checks on the locked row
ListingService ..> Listing : locks with lockForCheckout
ListingService ..> ListingImage : orders and frames

class FormRequest {
  <<abstract>>
  +authorize() bool
  +rules() array
}
class ListingRequest {
  <<abstract>>
  #detailRules() array
  #listingType() ListingType
  +photoLayout() array
}
class StoreListingRequest {
  +rules() array
}
class UpdateListingRequest {
  +rules() array
  +removeImageIds() array
}
class LandingSearchRequest {
  +rules() array
  +terms() string
  +campus() string
  +sort() string
  +boardQuery() array
}
FormRequest <|-- ListingRequest
ListingRequest <|-- StoreListingRequest
ListingRequest <|-- UpdateListingRequest
FormRequest <|-- LandingSearchRequest

class Controller {
  <<abstract>>
}
Controller <|-- CartController
Controller <|-- CheckoutController
Controller <|-- PaymentCallbackController
Controller <|-- OrderController
Controller <|-- OrderActionController
class CartController {
  +index(Request) View
  +store(AddToCartRequest) Response
  +destroy(Request, cartItem) Response
}
class CheckoutController {
  +show(Request) View
  +store(CheckoutRequest, PaymentGateway) RedirectResponse
  +result(Payment) View
}
class PaymentCallbackController {
  +success(Request) RedirectResponse
  +fail(Request) RedirectResponse
  +cancel(Request) RedirectResponse
  +ipn(Request) Response
}
CartController --> CartService
CheckoutController --> CheckoutService
PaymentCallbackController --> PaymentCallbackService
class OrderController {
  +index(Request) View
  +show(Request, Order) View
}
class OrderActionController {
  +confirm(Request, Order) RedirectResponse
  +handOver(Request, Order) RedirectResponse
  +cancel(CancelOrderRequest, Order) RedirectResponse
  +complete(Request, Order) RedirectResponse
}
OrderActionController --> OrderService

Controller <|-- LandingController
Controller <|-- ListingController
Controller <|-- ListingActionController
Controller <|-- ListingQuestionController
class LandingController {
  +__invoke(LandingSearchRequest) Response
}
class ListingController {
  +mine(Request) View
  +create() View
  +store(StoreListingRequest) RedirectResponse
  +show(Request, Listing) View
  +edit(Request, Listing) View
  +update(UpdateListingRequest, Listing) RedirectResponse
  +destroy(Request, Listing) RedirectResponse
}
class ListingActionController {
  +withdraw(Request, Listing) RedirectResponse
  +republish(Request, Listing) RedirectResponse
  +markSold(Request, Listing) RedirectResponse
}
class ListingQuestionController {
  +store(AskQuestionRequest, Listing) RedirectResponse
  +answer(AnswerQuestionRequest, ListingQuestion) RedirectResponse
  +destroy(ListingQuestion) RedirectResponse
}
LandingController ..> LandingSearchRequest : validated by
LandingController ..> Listing : searches, filters, sorts
ListingController --> ListingService
ListingActionController --> ListingService
ListingQuestionController ..> ListingQuestionPolicy : authorizes with

class DomainException
class RuntimeException
DomainException <|-- CartRefusal
DomainException <|-- CheckoutRefusal
RuntimeException <|-- PaymentGatewayError
DomainException <|-- InvalidOrderTransition
DomainException <|-- OrderChanged
DomainException <|-- ListingChanged
DomainException <|-- ListingRefusal
ListingService ..> ListingChanged : throws
ListingService ..> ListingRefusal : throws

class OrderStatus {
  <<enumeration>>
  PENDING_PAYMENT
  PLACED
  CONFIRMED
  HANDED_OVER
  COMPLETED
  CANCELLED
  +canTransitionTo(OrderStatus) bool
}
class ListingStatus {
  <<enumeration>>
  ACTIVE
  RESERVED
  SOLD
  WITHDRAWN
  EXPIRED
  REMOVED
}
class PaymentStatus {
  <<enumeration>>
  INITIATED
  PAID
  FAILED
  CANCELLED
  EXPIRED
}
```

Every entity class in Figure 1 inherits from `Model` (Laravel's Eloquent base class). Figure 2 shows
seven of them to keep the figure readable. Query scopes such as `Listing::fromCampus()` are shown by
the name the code calls them with (Laravel defines them as `scopeFromCampus()`).

## How to read the relationships

| Symbol | Relationship | Example in this system |
|---|---|---|
| `──>` | **Association**: one class refers to another | a `User` *sells* `Listing`s |
| `◇──` (hollow diamond) | **Aggregation**: a whole groups parts that can exist without it | a `Category` groups `Listing`s; a `Payment` covers one `Order` per seller |
| `◆──` (filled diamond) | **Composition**: the parts live and die with the whole | an `Order` contains its `OrderItem`s and status history; a `Conversation` contains its `Message`s |
| `──▷` (hollow triangle) | **Inheritance**: a subclass extends a superclass | `User` extends `Model`; `CheckoutRefusal` extends `DomainException` |
| `‥▷` (dashed, hollow triangle) | **Realization**: a class implements an interface | `SslcommerzGateway` and `FakeGateway` implement `PaymentGateway` |
| `‥>` (dashed arrow) | **Dependency**: one class uses or creates another | `CheckoutService` creates `Order`s |

Multiplicities: `1` exactly one, `0..1` at most one, `0..*` any number, `1..*` at least one,
`0..5` up to five (a listing has at most five photos).
