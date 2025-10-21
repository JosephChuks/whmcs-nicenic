<?php

/**
 * WHMCS NiceNIC Domain Registrar Module
 * 
 * This module integrates NiceNIC domain registration services API V2 with WHMCS
 * 
 * @package    WHMCS
 * @author     Joseph Chuks <https://github.com/josephchuks/whmcs-nicenic>
 * @copyright  Copyright (c) 2025
 * @license    https://www.whmcs.com/
 * @version    1.0.0
 */

if (!defined("WHMCS")) {
	die("This file cannot be accessed directly");
}

use WHMCS\Domain\Registrar\Domain;
use WHMCS\Carbon;

function nicenic_getConfigArray()
{
	return array(
		'FriendlyName' => array(
			'Type' => 'System',
			'Value' => 'NiceNIC v2',
		),
		'Username' => array(
			'Type' => 'text',
			'Size' => '20',
			'Description' => 'Enter your NiceNIC Username',
		),
		'ApiSecret' => array(
			'Type' => 'text',
			'Size' => '500',
			'Description' => 'Enter your NiceNIC API V2 Secret',
		),
	);
}

function nicenic_makeApiCall($category, $action, $queryParams = [], $params = [])
{
	$username = trim($params['Username']);
	$apiSecret = trim($params['ApiSecret']);

	$queryString = http_build_query(array_merge([
		'category' => $category,
		'action' => $action
	], $queryParams));

	$url = 'http://api.nicenic.net/v2/?' . $queryString;

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_USERAGENT, 'WHMCS NiceNIC Module');
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Authorization: ' . $username . ':' . $apiSecret,
	]);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$curlError = curl_error($ch);
	curl_close($ch);

	if ($response === false) {
		return ['error' => 'API connection failed: ' . $curlError];
	}

	$decoded = json_decode($response, true);

	if (!is_array($decoded)) {
		return ['error' => 'Invalid JSON response'];
	}

	if ($httpCode !== 200 || !isset($decoded['code']) || $decoded['code'] != 0) {
		return ['error' => $decoded['msg'] ?? 'API error'];
	}

	return $decoded;
}

function nicenic_GetDomainInformation($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$response = nicenic_makeApiCall('domain', 'info', ['domain' => $domain], $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	$data = $response['data'] ?? [];
	$nameservers = [];
	if (isset($data['nameservers']) && is_array($data['nameservers'])) {
		foreach ($data['nameservers'] as $i => $ns) {
			$nameservers['ns' . ($i + 1)] = $ns;
		}
	}

    return (new Domain)
        ->setDomain($params['domain'])
        ->setNameservers($nameservers)
        ->setRegistrationStatus(Domain::STATUS_ACTIVE)
        ->setExpiryDate(Carbon::createFromFormat('Y-m-d', $data['expired_date']));
}

function nicenic_GetContactDetails($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$response = nicenic_makeApiCall('domain', 'info', ['domain' => $domain], $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	$contacts = $response['data']['contacts']['registrant'] ?? [];
	$nameParts = explode(' ', $contacts['name'] ?? '', 2);

	$base = [
		"First Name" => $nameParts[0] ?? '',
		"Last Name" => $nameParts[1] ?? '',
		"Company Name" => $contacts['organization'] ?? '',
		"Email Address" => $contacts['email'] ?? '',
		"Address 1" => $contacts['address'] ?? '',
		"City" => $contacts['city'] ?? '',
		"State" => $contacts['state'] ?? '',
		"Postcode" => $contacts['postcode'] ?? '',
		"Country" => $contacts['country'] ?? '',
		"Phone Number" => $contacts['phone'] ?? ''
	];

	return [
		'success' => true,
		'Registrant' => $base,
		'Admin' => $base,
		'Tech' => $base,
		'Billing' => $base
	];
}

function nicenic_SaveContactDetails($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$contact = $params['contactdetails']['Registrant'];

	$queryParams = [
		'domain' => $domain,
		'name' => $contact['First Name'] . ' ' . $contact['Last Name'],
		'organization' => $contact['Company Name'],
		'email' => $contact['Email Address'],
		'address' => $contact['Address 1'],
		'city' => $contact['City'],
		'state' => $contact['State'],
		'postcode' => $contact['Postcode'],
		'country' => $contact['Country'],
		'phone' => $contact['Phone Number'],
		'fax' => $contact['Phone Number']
	];

	$response = nicenic_makeApiCall('domain', 'change_contact', $queryParams, $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	return ['success' => true, 'message' => $response['msg'] ?? 'Contact updated'];
}

function nicenic_RegisterDomain($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$period = $params['regperiod'] ?: 1;

	$queryParams = [
		'domain' => $domain,
		'year' => $period,
		'organization' => $params['companyname'] ?: ($params['firstname'] . ' ' . $params['lastname']),
		'name' => $params['firstname'] . ' ' . $params['lastname'],
		'country' => $params['country'],
		'state' => $params['state'],
		'city' => $params['city'],
		'address' => $params['address1'],
		'postcode' => $params['postcode'],
		'phone' => $params['phonenumber'],
		'fax' => $params['fax'] ?: $params['phonenumber'],
		'email' => $params['email']
	];

	for ($i = 1; $i <= 5; $i++) {
		if (!empty($params['ns' . $i])) {
			$queryParams['dns' . $i] = $params['ns' . $i];
		}
	}

	$response = nicenic_makeApiCall('domain', 'register', $queryParams, $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	return ['success' => true, 'message' => $response['msg'] ?? 'Domain registered successfully'];
}

function nicenic_RenewDomain($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$period = $params['regperiod'] ?: 1;
	$expiry = $params['expirydate'];

	$queryParams = [
		'domain' => $domain,
		'deaddate' => $expiry,
		'year' => $period
	];

	$response = nicenic_makeApiCall('domain', 'renew', $queryParams, $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	return [
		'success' => true,
		'message' => $response['msg'] ?? 'Domain renewed successfully',
		'expirydate' => $response['data']['new_expired_date'] ?? ''
	];
}

function nicenic_TransferDomain($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];
	$period = $params['regperiod'] ?: 1;
	$authCode = $params['eppcode'];

	$queryParams = [
		'domain' => $domain,
		'authcode' => $authCode,
		'year' => $period,
		'organization' => $params['companyname'] ?: ($params['firstname'] . ' ' . $params['lastname']),
		'name' => $params['firstname'] . ' ' . $params['lastname'],
		'country' => $params['country'],
		'state' => $params['state'],
		'city' => $params['city'],
		'address' => $params['address1'],
		'postcode' => $params['postcode'],
		'phone' => $params['phonenumber'],
		'fax' => $params['fax'] ?: $params['phonenumber'],
		'email' => $params['email']
	];

	for ($i = 1; $i <= 5; $i++) {
		if (!empty($params['ns' . $i])) {
			$queryParams['dns' . $i] = $params['ns' . $i];
		}
	}

	$response = nicenic_makeApiCall('domain', 'transfer', $queryParams, $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	return ['success' => true, 'message' => $response['msg'] ?? 'Domain transfer initiated successfully'];
}

function nicenic_SaveNameservers($params)
{
	$domain = $params['sld'] . '.' . $params['tld'];

	$queryParams = ['domain' => $domain];

	$nameserversSet = false;
	for ($i = 1; $i <= 5; $i++) {
		if (!empty($params['ns' . $i])) {
			$queryParams['dns' . $i] = $params['ns' . $i];
			$nameserversSet = true;
		}
	}

	if (!$nameserversSet) {
		return ['error' => 'At least one nameserver is required'];
	}

	$response = nicenic_makeApiCall('domain', 'change_dns', $queryParams, $params);

	if (isset($response['error'])) {
		return ['error' => $response['error']];
	}

	return ['success' => true, 'message' => $response['msg'] ?? 'Nameservers updated successfully'];
}

function nicenic_GetEPPCode($params)
{
	return array(
		'error' => 'This function is not supported'
	);
}


function nicenic_ReleaseDomain($params)
{
	return array(
		'error' => 'This function is not supported'
	);
}


function nicenic_GetRegistrarLock($params)
{
	return array(
		'error' => 'This function is not supported'
	);
}

function nicenic_SaveRegistrarLock($params)
{
	return array(
		'error' => 'This function is not supported'
	);
}
