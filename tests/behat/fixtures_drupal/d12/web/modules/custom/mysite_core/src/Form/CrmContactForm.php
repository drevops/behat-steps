<?php

declare(strict_types=1);

namespace Drupal\mysite_core\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Sends a contact to the CRM named by the "my_crm.settings" config.
 */
final class CrmContactForm extends FormBase {

  public function __construct(
    private readonly ClientInterface $httpClient,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('http_client'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mysite_core_crm_contact_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#required' => TRUE,
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Send'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $base_url = $this->config('my_crm.settings')->get('base_url');

    try {
      $this->httpClient->request('POST', $base_url . '/contacts', ['json' => ['email' => $form_state->getValue('email')]]);
    }
    catch (GuzzleException) {
      $this->messenger()->addError($this->t('Your message could not be sent.'));

      return;
    }

    $this->messenger()->addStatus($this->t('Your message has been sent.'));
  }

}
