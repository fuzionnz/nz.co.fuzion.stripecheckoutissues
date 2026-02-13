<?php

require_once 'stripecheckoutissues.civix.php';
// phpcs:disable
use CRM_StripeCheckoutIssues_ExtensionUtil as E;
// phpcs:enable

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function stripecheckoutissues_civicrm_config(&$config): void {
  _stripecheckoutissues_civix_civicrm_config($config);

  // Add template directory
  $extDir = __DIR__ . DIRECTORY_SEPARATOR . 'templates';
  CRM_Core_Smarty::singleton()->addTemplateDir($extDir);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function stripecheckoutissues_civicrm_install(): void {
  _stripecheckoutissues_civix_civicrm_install();
  
  // Create the database view (matches Jitendra's query exactly)
  $sql = "
    CREATE OR REPLACE VIEW civicrm_stripe_checkout_issues AS
    SELECT 
        checkout_webhook.id AS id,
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
    ORDER BY checkout_webhook.created_date DESC
  ";
  
  CRM_Core_DAO::executeQuery($sql);
}

/**
 * Implements hook_civicrm_uninstall().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_uninstall
 */
function stripecheckoutissues_civicrm_uninstall(): void {
  _stripecheckoutissues_civix_civicrm_uninstall();
  
  // Drop the database view
  CRM_Core_DAO::executeQuery("DROP VIEW IF EXISTS civicrm_stripe_checkout_issues");
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function stripecheckoutissues_civicrm_enable(): void {
  _stripecheckoutissues_civix_civicrm_enable();
  
  // Rebuild menu to register our custom page
  CRM_Core_Menu::store();
}

/**
 * Implements hook_civicrm_disable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_disable
 */
function stripecheckoutissues_civicrm_disable(): void {
  _stripecheckoutissues_civix_civicrm_disable();
}

/**
 * Implements hook_civicrm_xmlMenu().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_xmlMenu
 */
function stripecheckoutissues_civicrm_xmlMenu(&$files): void {
  $files[] = E::path('xml/Menu/stripecheckoutissues.xml');
}

