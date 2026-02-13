<?php
namespace Civi\Api4\Action\StripeCheckoutIssue;

use Civi\Api4\Generic\Result;

/**
 * Fix a problematic Stripe Checkout payment.
 */
class Fix extends \Civi\Api4\Generic\AbstractAction {

  /**
   * ID (webhook ID) of the record to fix
   * 
   * @var int
   * @required
   */
  protected $id;

  /**
   * @param \Civi\Api4\Generic\Result $result
   */
  public function _run(Result $result) {
    try {
      // Ensure ID is an integer
      $recordId = (int)$this->id;
      
      // Get the record details using direct SQL to avoid type issues
      $sql = "SELECT * FROM civicrm_stripe_checkout_issues WHERE id = %d";
      $dao = \CRM_Core_DAO::executeQuery(sprintf($sql, $recordId));
      
      if (!$dao->fetch()) {
        throw new \Exception("Record not found with ID: {$recordId}");
      }
      
      $contributionId = (int)$dao->contribution_id;
      $paymentIntentId = $dao->payment_intent_id;
      $webhookId = (int)$dao->checkout_webhook_id;
      $contactName = $dao->display_name;
      $paymentProcessorId = (int)$dao->payment_processor_id;
      
      // Validate we have the required data
      if (empty($contributionId)) {
        throw new \Exception("No contribution ID found in record");
      }
      
      if (empty($paymentIntentId)) {
        throw new \Exception("No payment intent ID found in record");
      }
      
      if (empty($webhookId)) {
        throw new \Exception("No webhook ID found in record");
      }

      if (empty($paymentProcessorId)) {
        throw new \Exception("No payment processor ID found in record");
      }
      
      // Step 1: Update the contribution's transaction ID
      $sql = sprintf(
        "UPDATE civicrm_contribution SET trxn_id = '%s' WHERE id = %d",
        \CRM_Core_DAO::escapeString($paymentIntentId),
        $contributionId
      );
      \CRM_Core_DAO::executeQuery($sql);
      
      // Step 2: Reset the webhook status
      $sql = sprintf(
        "UPDATE civicrm_paymentprocessor_webhook 
         SET status = 'new', processed_date = NULL 
         WHERE id = %d",
        $webhookId
      );
      \CRM_Core_DAO::executeQuery($sql);
      
      // Step 3: Reprocess webhooks
      $webhookSuccess = FALSE;
      $webhookError = NULL;
      $chargeWebhookId = NULL;
      try {
        // Reprocess checkout.session.completed
        civicrm_api3('Job', 'process_paymentprocessor_webhooks', [
          'payment_processor_id' => $paymentProcessorId,
        ]);
        
        // Small delay to ensure webhooks are picked up
        usleep(500000); // 0.5 seconds
        
        // Find and reprocess charge.succeeded webhook
        $escapedPaymentIntent = \CRM_Core_DAO::escapeString($paymentIntentId);
        $sql = sprintf(
          "SELECT id FROM civicrm_paymentprocessor_webhook 
           WHERE identifier LIKE '%s%%'
           AND `trigger` = 'charge.succeeded'
           ORDER BY created_date DESC
           LIMIT 1",
          $escapedPaymentIntent
        );
        $chargeWebhookDao = \CRM_Core_DAO::executeQuery($sql);
        
        if ($chargeWebhookDao->fetch()) {
          $chargeWebhookId = (int)$chargeWebhookDao->id;
          
          // Reset the charge.succeeded webhook
          $sql = sprintf(
            "UPDATE civicrm_paymentprocessor_webhook 
             SET status = 'new', processed_date = NULL 
             WHERE id = %d",
            $chargeWebhookId
          );
          \CRM_Core_DAO::executeQuery($sql);
          
          // Process all pending webhooks (which will include this one)
          civicrm_api3('Job', 'process_paymentprocessor_webhooks', [
            'payment_processor_id' => $paymentProcessorId,
          ]);
        }
        $webhookSuccess = TRUE;
      }
      catch (\Exception $e) {
        // Webhook processing failed but continue
        $webhookError = $e->getMessage();
      }

      // Step 4: Verify the fix worked
      $sql = sprintf(
        "SELECT contribution_status_id, trxn_id 
         FROM civicrm_contribution 
         WHERE id = %d",
        $contributionId
      );
      $dao = \CRM_Core_DAO::executeQuery($sql);
      $dao->fetch();
      $completedStatusId = (int)\CRM_Core_PseudoConstant::getKey('CRM_Contribute_BAO_Contribution', 'contribution_status_id', 'Completed');
      $isFixed = ((int)$dao->contribution_status_id === $completedStatusId);
      $result[] = [
        'id' => $recordId,
        'contribution_id' => $contributionId,
        'contact_name' => $contactName,
        'payment_intent_id' => $paymentIntentId,
        'webhook_id' => $webhookId,
        'charge_webhook_id' => $chargeWebhookId,
        'trxn_id_updated' => TRUE,
        'webhook_reset' => TRUE,
        'webhook_reprocessed' => $webhookSuccess,
        'webhook_error' => $webhookError,
        'is_fixed' => $isFixed,
        'new_status' => $isFixed ? 'Completed' : 'Pending',
        'message' => $isFixed
          ? "Successfully fixed payment for {$contactName}. Contribution is now Completed."
          : "Updated contribution {$contributionId} but status is still Pending. Manual review needed.",
      ];
      
      \Civi::log()->info("StripeCheckoutIssue Fix: Contribution {$contributionId} for {$contactName} - Fixed: " . ($isFixed ? 'YES' : 'NO'));
      
    }
    catch (\Exception $e) {
      $result[] = [
        'id' => $this->id ?? NULL,
        'success' => FALSE,
        'error' => $e->getMessage(),
        'message' => "Failed to fix payment: " . $e->getMessage(),
      ];
      
      \Civi::log()->error("StripeCheckoutIssue Fix failed: " . $e->getMessage());
    }
  }

}
