<?php

/**
 * SPDX-FileCopyrightText: 2018 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Controller;

use OCA\User_SAML\SAMLSettings;
use OCA\User_SAML\Settings\Admin;
use OCA\User_SAML\Vendor\OneLogin\Saml2\Constants;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IRequest;

/**
 * @psalm-api
 */
class SettingsController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private readonly IAppConfig $appConfig,
		private readonly Admin $admin,
		private readonly SAMLSettings $samlSettings,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * @return DataResponse<Http::STATUS_OK, array{providerIds: string}, array{}>
	 * @throws \OCP\DB\Exception
	 */
	#[AuthorizedAdminSetting(Admin::class)]
	public function getSamlProviderIds(): DataResponse {
		$keys = array_keys($this->samlSettings->getListOfIdps());
		return new DataResponse([ 'providerIds' => implode(',', $keys)]);
	}

	/**
	 * @return array of categories containing entries for each config parameter with their value
	 */
	#[AuthorizedAdminSetting(Admin::class)]
	public function getSamlProviderSettings(int $providerId): array {
		/**
		 * This uses the list of available config parameters from the admin section
		 * and extends it with fields that are not coming from \OCA\User_SAML\Settings\Admin
		 */
		$params = $this->admin->getForm()->getParams();
		$params['idp'] = [
			'singleLogoutService.url' => ['required' => false],
			'singleLogoutService.responseUrl' => ['required' => false],
			'singleSignOnService.url' => ['required' => false],
			'entityId' => ['required' => false],
			'x509cert' => ['required' => false],
			'passthroughParameters' => ['required' => false],
		];
		/* Fetch all config values for the given providerId */
		$settings = [];

		// initialize settings with default value for option box (others are left empty)
		$settings['sp']['name-id-format'] = Constants::NAMEID_UNSPECIFIED;
		$storedSettings = $this->samlSettings->get($providerId);
		foreach ($params as $category => $content) {
			if ($content === '' || $content === null || $category === 'providers' || $category === 'type') {
				continue;
			}
			foreach ($content as $setting => $details) {
				/* use security as category instead of security-* */
				if (str_starts_with((string)$category, 'security-')) {
					$category = 'security';
				}
				// make sure we properly fetch the attribute mapping
				// as this is the only category that has the saml- prefix on config keys
				if (str_starts_with((string)$category, 'attribute-mapping')) {
					$category = 'attribute-mapping';
					$key = 'saml-attribute-mapping' . '-' . $setting;
				} elseif (str_starts_with($category, 'user-filter')) {
					$category = 'user-filter';
					$key = 'saml-user-filter' . '-' . $setting;
				} elseif ($category === 'name-id-formats') {
					if ($setting === ($storedSettings['sp-name-id-format'] ?? null)) {
						$settings['sp']['name-id-format'] = $storedSettings['sp-name-id-format'];
						//continue 2;
					}
					continue;
				} else {
					$key = $category . '-' . $setting;
				}

				if (isset($details['global']) && $details['global']) {
					// Global settings are checkboxes, read from oc_appconfig as bool
					$settings[$category][$setting] = $this->appConfig->getAppValueBool($key) ? '1' : '0';
				} else {
					$settings[$category][$setting] = $storedSettings[$key] ?? '';
				}
			}
		}
		return $settings;
	}

	#[AuthorizedAdminSetting(Admin::class)]
	public function deleteSamlProviderSettings(int $providerId): Response {
		$this->samlSettings->delete($providerId);
		return new Response();
	}

	#[AuthorizedAdminSetting(Admin::class)]
	public function setProviderSetting(int $providerId, array $newConfigs): Response {
		$configuration = $this->samlSettings->get($providerId);
		foreach ($newConfigs as $configKey => $configValue) {
			$configuration[$configKey] = $configValue;
		}
		$this->samlSettings->set($providerId, $configuration);
		return new Response();
	}

	/*
	 * @return DataResponse<Http::STATUS_OK, array{id: int}, array{}>
	 */
	#[AuthorizedAdminSetting(Admin::class)]
	public function newSamlProviderSettingsId(): DataResponse {
		return new DataResponse(['id' => $this->samlSettings->getNewProviderId()]);
	}
}
