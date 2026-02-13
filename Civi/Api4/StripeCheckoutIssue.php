<?php
namespace Civi\Api4;

/**
 * StripeCheckoutIssue entity.
 *
 * Provided by the Stripe Checkout Issues Tracker extension.
 *
 * @package Civi\Api4
 * @searchable none
 * @since 5.19
 */
class StripeCheckoutIssue extends Generic\AbstractEntity {

  /**
   * @param bool $checkPermissions
   * @return Action\StripeCheckoutIssue\Get
   */
  public static function get($checkPermissions = TRUE) {
    return (new Action\StripeCheckoutIssue\Get(__CLASS__, __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  /**
   * Fix a problematic payment
   * 
   * @param bool $checkPermissions
   * @return Action\StripeCheckoutIssue\Fix
   */
  public static function fix($checkPermissions = TRUE) {
    return (new Action\StripeCheckoutIssue\Fix(__CLASS__, __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  /**
   * @param bool $checkPermissions
   * @return Generic\BasicGetFieldsAction
   */
  public static function getFields($checkPermissions = TRUE) {
    return (new Generic\BasicGetFieldsAction(__CLASS__, __FUNCTION__, function() {
      return [
        [
          'name' => 'id',
          'title' => 'ID',
          'data_type' => 'Integer',
          'description' => 'Webhook ID (primary identifier)',
        ],
        [
          'name' => 'contact_id',
          'title' => 'Contact ID',
          'data_type' => 'Integer',
          'description' => 'Contact ID',
        ],
        [
          'name' => 'checkout_webhook_id',
          'title' => 'Webhook ID',
          'data_type' => 'Integer',
          'description' => 'Payment Processor Webhook ID (use for reprocessing)',
        ],
        [
          'name' => 'contribution_id',
          'title' => 'Contribution ID',
          'data_type' => 'Integer',
          'description' => 'CiviCRM Contribution ID',
        ],
        [
          'name' => 'current_trxn_id',
          'title' => 'Current Trxn ID',
          'data_type' => 'String',
          'description' => 'Current transaction ID on contribution (likely empty/NULL)',
        ],
        [
          'name' => 'total_amount',
          'title' => 'Amount',
          'data_type' => 'Money',
          'description' => 'Contribution amount',
        ],
        [
          'name' => 'contribution_status',
          'title' => 'Status',
          'data_type' => 'String',
          'description' => 'Contribution Status Label',
        ],
        [
          'name' => 'display_name',
          'title' => 'Contact Name',
          'data_type' => 'String',
          'description' => 'Contact display name',
        ],
        [
          'name' => 'receive_date',
          'title' => 'Receive Date',
          'data_type' => 'Timestamp',
          'description' => 'Contribution receive date',
        ],
        [
          'name' => 'payment_intent_id',
          'title' => 'Payment Intent ID',
          'data_type' => 'String',
          'description' => 'Stripe Payment Intent ID (SHOULD BE the trxn_id)',
        ],
        [
          'name' => 'created_date',
          'title' => 'Webhook Date',
          'data_type' => 'Timestamp',
          'description' => 'When webhook was created',
        ],
        [
          'name' => 'identifier',
          'title' => 'Identifier',
          'data_type' => 'String',
          'description' => 'Webhook Identifier',
        ],
        [
          'name' => 'message',
          'title' => 'Message',
          'data_type' => 'String',
          'description' => 'Webhook message',
        ],
        [
          'name' => 'webhook_status',
          'title' => 'Webhook Status',
          'data_type' => 'String',
          'description' => 'Webhook processing status',
        ],
        [
          'name' => 'contribution_status_id',
          'title' => 'Status ID',
          'data_type' => 'Integer',
          'description' => 'Contribution Status ID',
        ],
        [
          'name' => 'payment_processor_id',
          'title' => 'Payment Processor ID',
          'data_type' => 'Integer',
          'description' => 'Payment Processor ID from webhook',
        ],
      ];
    }))->setCheckPermissions($checkPermissions);
  }

  /**
   * @return array
   */
  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['access CiviCRM'],
      'get' => ['access CiviCRM'],
      'getFields' => [],
      'fix' => ['access CiviCRM', 'edit contributions'],
    ];
  }

  /**
   * @return string
   */
  public static function getInfo() {
    $info = parent::getInfo();
    $info['primary_key'] = ['id'];
    $info['searchable'] = 'secondary';
    return $info;
  }

}
