# Feature 4: Payments

**User story:** As a student, I want to pay my hostel fee online, in full or in instalments, so that I do not have to carry cash to the office.
**User story (administrator):** As an administrator, I want to confirm bank deposits and record refunds so that the payment records stay correct.

## Scope
Pay a confirmed booking by MTN Mobile Money, Telecel Cash, AirtelTigo Money, bank deposit or Paystack; instalments until the balance is cleared; mobile money is simulated (succeeds at once); bank deposits stay pending until an administrator confirms or rejects them; refunds for cancelled bookings.

## Acceptance criteria
- **Given** a fee of GH₵ 2,000 and GH₵ 1,000 already paid, **when** the student pays more than GH₵ 1,000, **then** the payment is refused.
- **Given** an invalid mobile number such as 123, **then** the payment is refused with an error.
- **Given** a bank deposit, **then** it is PENDING and counts towards the balance, but not as collected money, until the administrator confirms it.
- **Given** a Paystack payment that is abandoned or fails, **then** nothing is recorded and the balance does not change.
- **Given** a cancelled booking, **then** no new payments are accepted and the administrator can mark earlier payments as refunded.

## Example
Ama owes GH₵ 2,000 for Room A10. She pays GH₵ 1,000 by MTN Mobile Money (successful), then GH₵ 400 more (balance GH₵ 600). She pays GH₵ 200 by bank deposit with slip reference SLIP1234; it shows PENDING until the administrator clicks Confirm.

## External service: Paystack (test mode)
A student can also pay through Paystack's secure payment page (card or mobile money). The site sends the booking amount to Paystack, redirects the student, and when the student returns it asks Paystack to **verify** the transaction. The payment is recorded as SUCCESSFUL only if Paystack confirms status "success", the currency GHS and the exact amount. Abandoned or failed payments are never recorded. Test mode only: no real money is charged. The secret key lives in `config.php`, which Git ignores.

Known limits: no live account, no webhook, and "Mark refunded" only changes the status in our database (no refund is sent through Paystack).

Example: Kofi owes GH₵ 1,800 for Room O2. He clicks "Pay with Paystack", pays with the MTN test number on Paystack's page, and returns to see "Payment PAY-D5CAB6E4 of GH₵ 1,800.00 received through Paystack". The balance is GH₵ 0.00.

## Links
Requirements FR-26 to FR-38; tests TC-09, TC-24 to TC-34; table `payments`; guide: docs/05-design/paystack-integration-guide.md.
