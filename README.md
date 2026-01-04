# Wallet Service API

A production-ready REST API for managing digital wallets with multi-currency support, built with Laravel 11.

## Features

- Multi-currency wallet management (USD, EUR, GBP, etc.)
- Atomic transactions with ACID compliance
- Idempotency protection against duplicate transactions
- Integer-based money handling (no floating-point issues)
- Pessimistic locking for race condition prevention
- Double-entry bookkeeping for transfers
- Transaction history with filtering and pagination

## Quick Start

### Installation

```bash
# Clone and install
git clone <repository-url>
cd Wallet-App
composer install

# Setup environment
cp .env.example .env
php artisan key:generate

# Configure database in .env
DB_DATABASE=wallet_service
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Create database and migrate
mysql -u root -p -e "CREATE DATABASE wallet_service;"
php artisan migrate
php artisan db:seed  # Optional: sample data

# Start server
php artisan serve
```

API available at: `http://localhost:8000/api`

## API Endpoints

| Method | Endpoint | Description | Idempotency Key |
|--------|----------|-------------|----------------|
| `GET` | `/health` | Health check | No |
| `POST` | `/wallets` | Create wallet | No |
| `GET` | `/wallets` | List wallets | No |
| `GET` | `/wallets/{id}` | Get wallet details | No |
| `GET` | `/wallets/{id}/balance` | Get balance | No |
| `GET` | `/wallets/{id}/transactions` | Transaction history | No |
| `POST` | `/wallets/{id}/deposit` | Deposit funds | **Required** |
| `POST` | `/wallets/{id}/withdraw` | Withdraw funds | **Required** |
| `POST` | `/transfers` | Transfer between wallets | **Required** |

## API Examples

### Create Wallet

```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "John Doe", "currency": "USD"}'
```

**Response:**
```json
{
  "message": "Wallet created successfully.",
  "data": {
    "id": 1,
    "owner_name": "John Doe",
    "currency": "USD",
    "balance": 0,
    "formatted_balance": "$0.00"
  }
}
```

### Deposit Funds

```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440001" \
  -d '{"amount": 100.50}'
```

### Withdraw Funds

```bash
curl -X POST http://localhost:8000/api/wallets/1/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440002" \
  -d '{"amount": 50.00}'
```

### Transfer Between Wallets

```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440003" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 50.00
  }'
```

### Get Transaction History

```bash
curl "http://localhost:8000/api/wallets/1/transactions?type=deposit&per_page=20"
```

## Key Concepts

### Integer Money Handling
- API accepts: `100.50` (dollars)
- System stores: `10050` (cents)
- Prevents floating-point errors

### Idempotency
- Required for all POST operations (deposit, withdraw, transfer)
- Use UUID v4: `550e8400-e29b-41d4-a716-446655440000`
- Same key returns cached response (no duplicate transaction)
- Keys expire after 24 hours

### Transaction Rules
- All operations are atomic (database transactions)
- Pessimistic locking prevents race conditions
- Balance cannot go negative
- Transfers only between same-currency wallets
- Transfers create linked debit/credit transactions

## Configuration

Edit `config/wallet.php`:

```php
// Supported currencies
'supported_currencies' => ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD'],

// Transaction limits
'limits' => [
    'min_transaction_amount' => 1,      // 1 cent minimum
    'max_transaction_amount' => null,   // No maximum
],

// Idempotency
'idempotency' => [
    'key_expiry_hours' => 24,
],
```

## Error Handling

All errors follow consistent format:

```json
{
  "message": "Insufficient balance for this operation.",
  "status": false,
  "errors": ["Insufficient balance. Available: $30.00, Required: $50.00"],
  "status_code": 400
}
```

**Common Status Codes:**
- `200/201` - Success
- `400` - Bad request (insufficient funds, validation)
- `404` - Not found
- `422` - Validation error
- `500` - Server error

## Database Schema

**Wallets:**
- `id`, `owner_name`, `currency`, `balance`, `created_at`, `updated_at`

**Transactions:**
- `id`, `wallet_id`, `type`, `amount`, `balance_after`, `related_transaction_id`, `related_wallet_id`, `idempotency_key`, `created_at`

**Transaction Types:**
- `deposit` - Add funds
- `withdrawal` - Remove funds
- `transfer_debit` - Outgoing transfer
- `transfer_credit` - Incoming transfer

## Scaling & Improvements

### Performance Optimizations
- ✅ Database indexes on key fields
- ✅ Repository pattern enables caching
- 🔜 Redis for balance caching
- 🔜 Read replicas for queries
- 🔜 Queue system for async operations
- 🔜 Database sharding by currency/region

### Functional Enhancements
- 🔜 Multi-wallet per user
- 🔜 Transaction reversals/refunds
- 🔜 Scheduled/recurring transfers
- 🔜 Webhook notifications
- 🔜 Currency conversion with FX rates
- 🔜 CSV/PDF statement exports
- 🔜 Authentication (Laravel Sanctum)
- 🔜 Rate limiting

### Full Accounting Integration

**Current State:** Simplified transaction tracking
- Deposits/withdrawals: Single entry
- Transfers: Double-entry (linked debit/credit)
- Balance is source of truth

**Future Enhancement:** Complete double-entry accounting system

**When to Implement:**
- Regulated financial institution operations
- Need for audited financial statements
- Multi-entity accounting (marketplace platforms)
- Tax reporting requirements (1099s, VAT)
- Integration with ERP/general ledger systems
- GAAP/IFRS compliance needed

**Implementation Overview:**

**1. Chart of Accounts**
```
Assets
  └── Customer Wallets
Liabilities  
  └── Customer Liabilities
Equity
  └── Retained Earnings
Revenue
  └── Transaction Fees
Expenses
  └── Operating Costs
```

**2. Journal Entries**

Every transaction creates balanced journal entries:

```
Customer Deposit:
  Debit:  Customer Wallet (Asset)      $100
  Credit: Customer Liability           $100

Transfer:
  Debit:  Customer A Liability         $50
  Credit: Customer B Liability         $50

Withdrawal:
  Debit:  Customer Liability           $75
  Credit: Customer Wallet (Asset)      $75
```

**3. External Account Tracking**
- Link to bank accounts (Plaid/Stripe integration)
- Track payment processors (PayPal, Stripe)
- Settlement status tracking (pending, settled, failed)

**4. Financial Reporting**
- Balance Sheet (Assets = Liabilities + Equity)
- Income Statement (Revenue - Expenses)
- Cash Flow Statement
- Trial Balance (debits = credits)
- General Ledger
- Bank reconciliation

**5. Database Schema**

```sql
accounts
  - id, account_code, account_name, account_type, 
    normal_balance, parent_account_id

journal_entries
  - id, transaction_id, entry_date, description

journal_entry_lines
  - id, journal_entry_id, account_id, 
    debit_amount, credit_amount, wallet_id

external_accounts
  - id, user_id, account_type, account_number,
    provider_reference_id
```

**Benefits:**
- Complete audit trail for compliance
- Real-time financial statements
- Automated bank reconciliation
- Unbalanced entries impossible by design
- Multi-currency FX gain/loss tracking
- Complex fee structures support

**Trade-offs:**
- Higher complexity (requires accounting expertise)
- More database writes (4-6 records vs 1-2 per transaction)
- Increased storage requirements
- Longer development time

**Recommendation:** Start with current simplified approach. Migrate to full accounting when compliance, auditing, or complex financial operations are required. The repository/service architecture makes future migration feasible.

## Security Notes

- ✅ Input validation via Form Requests
- ✅ SQL injection prevention (Eloquent ORM)
- ✅ Race condition prevention (pessimistic locking)
- ✅ Idempotency prevents duplicate charges
- 🔜 Add authentication (Laravel Sanctum)
- 🔜 Add rate limiting
- 🔜 Use HTTPS in production
- 🔜 Implement fraud detection

## Logging

Logs location: `storage/logs/wallet-operations.log`

```bash
tail -f storage/logs/wallet-operations.log
```

## License

MIT License

---

**Version:** 1.0.0 | **Laravel:** 11.x | **PHP:** 8.2+
