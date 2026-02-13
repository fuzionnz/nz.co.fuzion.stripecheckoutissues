# Using the Fix Action in SearchKit

## What the Fix Action Does

The `fix` action automatically repairs problematic Stripe Checkout payments by:

1. **Updating the transaction ID**: Sets `civicrm_contribution.trxn_id` to the correct `payment_intent_id`
2. **Resetting the webhook**: Changes webhook status to 'new' and clears processed_date
3. **Reprocessing the webhook**: Triggers CiviCRM to process the webhook again
4. **Verifying the fix**: Checks if the contribution status changed to "Completed"

This works for BOTH scenarios:
- **Case A**: `current_trxn_id` is NULL (no transaction ID set)
- **Case B**: `current_trxn_id` is NOT NULL but wrong (has charge ID instead of payment intent ID)

## Adding the Action to Your SearchKit Display

### Method 1: Add as a Bulk Action

1. Go to your SearchKit display: **Stripe Checkout Issue Table 1**
2. Click **Edit Search**
3. Go to the display settings (click on "Stripe Checkout Issue Table 1" in left sidebar)
4. Scroll down to find **Actions** section
5. Enable actions if not already enabled
6. Add a new action:
   - **Action**: Choose "Fix" (from StripeCheckoutIssue entity)
   - **Label**: "Fix Payment"
   - **Style**: "primary" (shows as blue button)
   - **Confirm**: Check this box and add message: "Are you sure you want to fix this payment? This will update the contribution and reprocess the webhook."

7. Save the display

### Method 2: Add via Action Menu

The action will appear in the action menu (three dots) for each row automatically if actions are enabled in the display settings.

### Method 3: Test via API First

Before using in SearchKit, you can test the fix action via command line:

```bash
# Test fixing a specific payment (replace 12345 with actual webhook ID)
cv api4 StripeCheckoutIssue.fix id=12345
```

Example output:
```json
{
    "id": 12345,
    "contribution_id": 6789,
    "contact_name": "Jane Doe",
    "payment_intent_id": "pi_1234567890abcdef",
    "webhook_id": 12345,
    "trxn_id_updated": true,
    "webhook_reset": true,
    "webhook_reprocessed": true,
    "is_fixed": true,
    "new_status": "Completed",
    "message": "Successfully fixed payment for Jane Doe. Contribution is now Completed."
}
```

## Usage Workflow

### For Staff Using SearchKit:

1. **Open the SearchKit display** showing problematic payments
2. **Review each record** - check that:
   - `payment_intent_id` looks correct (starts with `pi_`)
   - `contribution_id` exists
   - Contact name matches expectations
3. **Click the "Fix Payment" button** or select from action menu
4. **Confirm the action** when prompted
5. **Check the result**:
   - Success message will show "Successfully fixed payment for [Name]"
   - The record should disappear from the list (since it's no longer "Pending")
   - If it doesn't disappear, refresh the page

### What Happens Behind the Scenes:

```sql
-- Step 1: Update contribution
UPDATE civicrm_contribution
SET trxn_id = 'pi_PAYMENT_INTENT_ID'
WHERE id = CONTRIBUTION_ID;

-- Step 2: Reset webhook
UPDATE civicrm_paymentprocessor_webhook
SET status = 'new', processed_date = NULL
WHERE id = WEBHOOK_ID;

-- Step 3: Reprocess (via API)
cv api3 Job.process_paymentprocessor_webhooks id=WEBHOOK_ID
```

### If Fix Fails:

The action will return an error message. Common issues:
- **Missing permissions**: User needs "edit contributions" permission
- **Webhook reprocessing failed**: Check CiviCRM logs for details
- **Status still Pending**: May need manual investigation - check membership rules, payment processor settings

## Monitoring

After fixing payments, staff should:
1. Check the SearchKit display is empty (all issues resolved)
2. Verify memberships are active
3. Confirm thank you emails were sent
4. Check Stripe dashboard matches CiviCRM

## Troubleshooting

If the fix action doesn't appear in SearchKit:
1. Make sure extension is enabled: `cv ext:list | grep stripe`
2. Clear caches: `cv flush`
3. Check user has "edit contributions" permission
4. Test via API: `cv api4 StripeCheckoutIssue.fix id=WEBHOOK_ID`
