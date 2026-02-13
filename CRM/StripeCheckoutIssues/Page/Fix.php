<?php
use CRM_StripeCheckoutIssues_ExtensionUtil as E;

/**
 * Page to fix a Stripe Checkout payment issue.
 */
class CRM_StripeCheckoutIssues_Page_Fix extends CRM_Core_Page {

  /**
   * Run the page.
   */
  public function run() {
    $id = CRM_Utils_Request::retrieve('id', 'Positive', $this, TRUE);

    try {
      // Call the Fix API
      $result = civicrm_api4('StripeCheckoutIssue', 'fix', [
        'id' => $id,
      ]);

      if (!empty($result[0])) {
        $fixResult = $result[0];
        $this->assign('fixResult', $fixResult);
        $this->assign('success', !empty($fixResult['is_fixed']));
        $this->assign('message', $fixResult['message'] ?? 'Fix completed');
      }
      else {
        $this->assign('success', FALSE);
        $this->assign('message', 'No result returned from fix action');
      }
    }
    catch (Exception $e) {
      $this->assign('success', FALSE);
      $this->assign('message', 'Error: ' . $e->getMessage());
    }

    parent::run();
  }

}
