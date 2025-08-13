# NiceNIC Domain Registrar Module for WHMCS

A comprehensive WHMCS domain registrar module that integrates with the NiceNIC API V2 for domain registration, management, and automated operations.

## Features

- **Domain Operations**
  - Domain availability checking
  - Domain registration
  - Domain renewal
  - Domain transfer
  - Domain information retrieval
  
- **Management Features**
  - Nameserver management
  - Contact information management
  - Domain lock/unlock functionality
  - EPP code retrieval
  - Domain release/deletion

- **WHMCS Integration**
  - Full WHMCS compatibility
  - Automated domain operations
  - Error handling and logging
  - Test mode for development

## Requirements

- WHMCS 7.0 or higher
- PHP 7.0 or higher with cURL extension
- Valid NiceNIC API credentials
- SSL/TLS support for secure API communication

## Installation

1. **Download the Module**
   - Save the `nicenic` file to your WHMCS installation directory

2. **Upload to WHMCS**
   ```
   /path/to/whmcs/modules/registrars/nicenic
   ```

3. **Activate the Module**
   - Login to your WHMCS Admin Panel
   - Navigate to **Setup → Products/Services → Domain Registrars**
   - Find "NiceNIC" in the list and click **Activate**

4. **Configure API Settings**
   - Click **Configure** next to the NiceNIC module
   - Enter your API credentials:
     - **Username**: Your NiceNIC API username
     - **API Secret**: Your NiceNIC API secret key
     - **Test Mode**: Enable for testing (optional)

## Configuration

### API Credentials

To obtain your API credentials:

1. Login to your NiceNIC account
2. Navigate to API settings
3. Generate or retrieve your API username and secret
4. Copy these credentials to the WHMCS module configuration


## Supported Domain Operations

### Domain Availability Check
### Domain Registration
### Domain Transfer
### Domain Renewal
### Domain Information
### Nameserver Management
### Contact Management


## Support

For technical support:

1. **Module Issues**: Check WHMCS documentation and community forums
2. **API Issues**: Contact NiceNIC support team
3. **Integration Problems**: Review error logs and API responses

## Security

- API credentials are encrypted in WHMCS database
- All API communications use secure HTTP headers
- Sensitive data is properly sanitized and validated

## Version History

### Version 1.0.0
- Initial release
- Complete domain registration workflow
- Full WHMCS integration
- Comprehensive error handling

## License

This module is provided under the WHMCS End User License Agreement (EULA).

## API Documentation

For complete API documentation, visit: [https://nicenic.net/reseller/apiv2.php](https://nicenic.net/reseller/apiv2.php)

**Base URL**: `http://api.nicenic.net/v2/`

**Authentication**: HTTP Authorization header
```
Authorization: username:api_secret
Content-Type: application/json
```


## Contributing

To contribute to this module:

1. Follow WHMCS coding standards
2. Test all changes thoroughly
3. Update documentation as needed
4. Ensure backward compatibility

---

**Note**: This module requires valid NiceNIC API credentials and active account. Contact NiceNIC for API access and documentation.