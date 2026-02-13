<?php

use CRM_StripeCheckoutIssues_ExtensionUtil as E;

class CRM_StripeCheckoutIssues_Page_Report extends CRM_Core_Page {

  public function run() {
    CRM_Utils_System::setTitle(E::ts('Stripe Checkout Payment Issues'));

    // Get the data
    $issues = \Civi\Api4\StripeCheckoutIssue::get(FALSE)
      ->setLimit(0)
      ->execute();

    $this->assign('issues', $issues);
    $this->assign('count', count($issues));

    parent::run();
  }

}
