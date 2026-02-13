# Stripe Checkout Issues Tracker Extension

This CiviCRM extension exposes Stripe Checkout payment issues as a custom SearchKit entity, making it easy to identify and track contributions that succeeded in Stripe but are stuck in "Pending" status in CiviCRM.

## What it does

This extension:
1. Creates a database VIEW called `civicrm_stripe_checkout_issues`
2. Exposes this view as a custom SearchKit entity called `StripeCheckoutIssue`
3. Allows you to create SearchKit searches and displays to monitor these issues

## Installation

1. Copy this extension folder to your CiviCRM extensions directory (usually `sites/default/files/civicrm/ext/` or similar)

2. Enable the extension:
   ```bash
   cv en stripecheckoutissues
   ```
   
   Or via UI: **Administer → System Settings → Extensions** → Find "Stripe Checkout Issues Tracker" → Click **Enable**

3. The database view will be automatically created on installation

## Usage

### Create a SearchKit Display

1. Go to: **Search → SearchKit → New Search**
2. Select entity: **Stripe Checkout Issue**
3. The entity will show all the available fields:
   - **checkout_webhook_id** - Webhook ID to use for reprocessing
   - **contribution_id** - The contribution that needs fixing
   - **payment_intent_id** - What the trxn_id SHOULD be
   - **current_trxn_id** - What it currently is (likely empty/NULL)
   - **display_name** - Contact name who made the payment
   - **total_amount** - Payment amount
   - **contribution_status** - Contribution status (will be "Pending")
   - **receive_date** - When payment was made
   - **contact_id** - Contact ID
   - **created_date** - When webhook was created
   - And more...

4. Add columns you want to display (recommended columns):
   - display_name
   - contribution_id
   - payment_intent_id
   - current_trxn_id
   - total_amount
   - contribution_status
   - receive_date
   - checkout_webhook_id

5. Save your search

### Fixing Individual Issues

For each problematic payment found, fix it with these steps:

1. Note the **contribution_id**, **payment_intent_id**, and **webhook_id** from SearchKit

2. Run these SQL commands:
   ```sql
   UPDATE civicrm_contribution 
   SET trxn_id = 'PAYMENT_INTENT_ID' 
   WHERE id = CONTRIBUTION_ID;
   
   UPDATE civicrm_paymentprocessor_webhook 
   SET status = 'new', processed_date = NULL 
   WHERE id = WEBHOOK_ID;
   ```

3. Then reprocess the webhook:
   ```bash
   cv api3 Job.process_paymentprocessor_webhooks id=WEBHOOK_ID
   ```

4. Verify the contribution is now "Completed" and membership is active

## The Database View

The extension creates this view (matches Jitendra's query exactly):

```sql
CREATE OR REPLACE VIEW civicrm_stripe_checkout_issues AS
SELECT 
    ct.id AS contact_id,
    checkout_webhook.id AS checkout_webhook_id,
    CAST(
        SUBSTRING_INDEX(
            SUBSTRING_INDEX(checkout_webhook.message, 'coid:', -1),
            ' ',
            1
        ) AS UNSIGNED
    ) AS contribution_id,
    c.trxn_id AS current_trxn_id,
    c.total_amount,
    cs.label AS contribution_status,
    ct.display_name,
    c.receive_date,
    SUBSTRING_INDEX(checkout_webhook.identifier, ':', 1) AS payment_intent_id,
    checkout_webhook.created_date,
    checkout_webhook.identifier,
    checkout_webhook.message,
    checkout_webhook.status AS webhook_status,
    c.contribution_status_id,
    checkout_webhook.payment_processor_id
FROM civicrm_paymentprocessor_webhook checkout_webhook
LEFT JOIN civicrm_contribution c
    ON c.id = CAST(
        SUBSTRING_INDEX(
            SUBSTRING_INDEX(checkout_webhook.message, 'coid:', -1),
            ' ',
            1
        ) AS UNSIGNED
    )
LEFT JOIN civicrm_option_value cs
    ON cs.value = c.contribution_status_id
    AND cs.option_group_id = (SELECT id FROM civicrm_option_group WHERE name = 'contribution_status')
LEFT JOIN civicrm_contact ct
    ON ct.id = c.contact_id
WHERE checkout_webhook.trigger = 'checkout.session.completed'
  AND checkout_webhook.message LIKE '%charge.succeeded flagged for re-process%'
  AND c.contribution_status_id = (
    SELECT ov.value FROM civicrm_option_value ov
    INNER JOIN civicrm_option_group og ON og.id = ov.option_group_id
    WHERE og.name = 'contribution_status' AND ov.name = 'Pending'
  )
ORDER BY checkout_webhook.created_date DESC;
```

## Uninstallation

The database view will be automatically dropped when you uninstall the extension.

## Technical Details

- **Extension Key**: nz.co.fuzion.stripecheckoutissues
- **Entity Name**: StripeCheckoutIssue
- **View Name**: civicrm_stripe_checkout_issues

## Credits

Developed by Fuzion based on the StackExchange solution for exposing custom database views in SearchKit.
