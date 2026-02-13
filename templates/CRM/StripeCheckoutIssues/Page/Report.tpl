{* Stripe Checkout Payment Issues Report *}
<div class="crm-block crm-content-block">

  <h3>Stripe Checkout Payment Issues</h3>
  
  {if $count eq 0}
    <div class="messages status">
      <div class="icon inform-icon"></div>
      No payment issues found! All Stripe Checkout payments are processing correctly.
    </div>
  {else}
    <div class="messages warning">
      <div class="icon alert-icon"></div>
      <strong>{$count} payment(s)</strong> succeeded in Stripe but are stuck in "Pending" status in CiviCRM.
    </div>

    <table class="display">
      <thead>
        <tr>
          <th>Contact</th>
          <th>Contribution ID</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Date</th>
          <th>Payment Intent ID<br/><small>(Should be trxn_id)</small></th>
          <th>Current trxn_id</th>
          <th>Webhook ID<br/><small>(For reprocessing)</small></th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$issues item=issue}
        <tr>
          <td>
            <a href="{crmURL p='civicrm/contact/view' q="reset=1&cid=`$issue.contact_id`"}" target="_blank">
              {$issue.display_name}
            </a>
          </td>
          <td>
            <a href="{crmURL p='civicrm/contact/view/contribution' q="reset=1&id=`$issue.contribution_id`&cid=`$issue.contact_id`&action=view"}" target="_blank">
              {$issue.contribution_id}
            </a>
          </td>
          <td>${$issue.total_amount|crmMoney}</td>
          <td><span class="crm-error">{$issue.contribution_status}</span></td>
          <td>{$issue.receive_date|crmDate}</td>
          <td>
            <code style="font-size: 11px;">{$issue.payment_intent_id}</code>
          </td>
          <td>
            {if $issue.current_trxn_id}
              <code style="font-size: 11px;">{$issue.current_trxn_id}</code>
            {else}
              <em style="color: #999;">NULL</em>
            {/if}
          </td>
          <td><code>{$issue.checkout_webhook_id}</code></td>
          <td>
            <a href="#" class="button fix-payment" 
               data-contribution-id="{$issue.contribution_id}"
               data-webhook-id="{$issue.checkout_webhook_id}"
               data-payment-intent="{$issue.payment_intent_id}"
               data-contact-name="{$issue.display_name|escape}">
              <span><i class="crm-i fa-wrench"></i> Fix</span>
            </a>
          </td>
        </tr>
        {/foreach}
      </tbody>
    </table>

    <div class="crm-submit-buttons" style="margin-top: 20px;">
      <a href="{crmURL p='civicrm/admin/extensions' q='reset=1'}" class="button">
        <span>Back to Extensions</span>
      </a>
    </div>

    <div style="margin-top: 30px; padding: 15px; background: #f5f5f5; border-left: 4px solid #0071bd;">
      <h4>How to Fix These Issues</h4>
      <p>For each payment above, run these commands on the server:</p>
      <pre style="background: #fff; padding: 10px; overflow-x: auto;">
# Update the transaction ID
cv sql "UPDATE civicrm_contribution SET trxn_id = 'PAYMENT_INTENT_ID' WHERE id = CONTRIBUTION_ID;"

# Reset the webhook status
cv sql "UPDATE civicrm_paymentprocessor_webhook SET status = 'new', processed_date = NULL WHERE id = WEBHOOK_ID;"

# Reprocess the webhook
cv api3 Job.process_paymentprocessor_webhooks id=WEBHOOK_ID
      </pre>
      <p><strong>Replace:</strong> CONTRIBUTION_ID, PAYMENT_INTENT_ID, and WEBHOOK_ID with values from the table above.</p>
    </div>
  {/if}

</div>

<script type="text/javascript">
{literal}
CRM.$(function($) {
  $('.fix-payment').click(function(e) {
    e.preventDefault();
    var contributionId = $(this).data('contribution-id');
    var webhookId = $(this).data('webhook-id');
    var paymentIntent = $(this).data('payment-intent');
    var contactName = $(this).data('contact-name');
    
    var commands = 
      'cv sql "UPDATE civicrm_contribution SET trxn_id = \'' + paymentIntent + '\' WHERE id = ' + contributionId + ';"' + '\n\n' +
      'cv sql "UPDATE civicrm_paymentprocessor_webhook SET status = \'new\', processed_date = NULL WHERE id = ' + webhookId + ';"' + '\n\n' +
      'cv api3 Job.process_paymentprocessor_webhooks id=' + webhookId;
    
    CRM.alert(
      '<p>Copy and run these commands on the server to fix the payment for <strong>' + contactName + '</strong>:</p>' +
      '<pre style="background: #f5f5f5; padding: 10px; max-height: 300px; overflow: auto;">' + commands + '</pre>',
      'Fix Payment Commands',
      'info',
      {expires: 0}
    );
  });
});
{/literal}
</script>
