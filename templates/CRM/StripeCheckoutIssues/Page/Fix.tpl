<div class="crm-block crm-content-block">
  <h3>Fix Stripe Payment Result</h3>

  {if $success}
    <div class="messages status no-popup">
      <div class="icon inform-icon"></div>
      <strong>Success!</strong> {$message}
    </div>
  {else}
    <div class="messages error no-popup">
      <div class="icon error-icon"></div>
      <strong>Error:</strong> {$message}
    </div>
  {/if}

  {if $fixResult}
    <table class="crm-info-panel">
      <tr>
        <td class="label">Contact Name</td>
        <td>{$fixResult.contact_name}</td>
      </tr>
      <tr>
        <td class="label">Contribution ID</td>
        <td><a href="{crmURL p='civicrm/contact/view/contribution' q="action=view&reset=1&id=`$fixResult.contribution_id`&cid=`$fixResult.contact_id`"}">{$fixResult.contribution_id}</a></td>
      </tr>
      <tr>
        <td class="label">Payment Intent ID</td>
        <td>{$fixResult.payment_intent_id}</td>
      </tr>
      <tr>
        <td class="label">New Status</td>
        <td>{$fixResult.new_status}</td>
      </tr>
      <tr>
        <td class="label">Transaction ID Updated</td>
        <td>{if $fixResult.trxn_id_updated}Yes{else}No{/if}</td>
      </tr>
      <tr>
        <td class="label">Webhook Reprocessed</td>
        <td>{if $fixResult.webhook_reprocessed}Yes{else}No{/if}</td>
      </tr>
    </table>
  {/if}

  <div class="crm-submit-buttons">
    <a href="{crmURL p='civicrm/search' q='name=Stripe_Checkout_Issues'}" class="button"><span>Back to Search</span></a>
  </div>
</div>
