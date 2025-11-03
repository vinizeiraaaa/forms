# My Rocket Forms

Advanced WordPress form builder with drag-and-drop interface, conditional logic, and powerful integrations.

## Features

- 🎨 **Visual Builder** - Drag-and-drop form builder with live preview
- 📱 **Responsive** - Mobile-friendly forms out of the box
- 🔒 **Secure** - Built-in anti-spam, rate limiting, and validation
- 🎯 **Conditional Logic** - Show/hide fields based on conditions
- 📧 **Email Notifications** - Customizable email templates
- 🔗 **Webhooks** - Send data to external services
- 💾 **Entry Management** - View and export form submissions
- 🧩 **Extensible** - Hooks and filters for custom functionality

## Installation

1. Upload the `my-rocket-forms` folder to `/wp-content/plugins/`
2. Run `composer install` in the plugin directory
3. Run `npm install && npm run build` to build frontend assets
4. Activate the plugin through the 'Plugins' menu in WordPress

## Development

### Requirements

- PHP 7.4+
- Node.js 18+
- Composer

### Setup

```bash
# Install PHP dependencies
composer install

# Install JS dependencies
npm install

# Start development server
npm run dev

# Build for production
npm run build

# Run tests
composer test
npm test
```

### Project Structure

```
my-rocket-forms/
├── includes/           # PHP classes
│   ├── class-mrf-rest.php
│   ├── class-mrf-repository.php
│   ├── class-mrf-actions.php
│   ├── class-mrf-render.php
│   └── security/
├── src/               # React/TypeScript source
│   ├── components/
│   ├── store/
│   └── lib/
├── build/             # Compiled assets
├── migrations/        # Database migrations
└── tests/            # Tests
```

## Usage

### Creating a Form

1. Go to **Rocket Forms > Add New**
2. Drag fields from the sidebar to the canvas
3. Configure field properties in the inspector
4. Click **Save**

### Displaying a Form

Use the shortcode:

```
[mrf id="123"]
```

Or use the Gutenberg block: **Rocket Forms > MRF Form**

### Handling Submissions

Forms can trigger multiple actions:

- **Email** - Send notifications
- **Webhook** - POST data to external URLs
- **Redirect** - Redirect after submission
- **Custom** - Use hooks to add your own actions

### Hooks & Filters

```php
// Before submission
add_action('mrf_before_submit', function($form_id, $data) {
    // Your code
}, 10, 2);

// After submission
add_action('mrf_after_submit', function($form_id, $entry_id, $data) {
    // Your code
}, 10, 3);

// Modify email payload
add_filter('mrf_email_message', function($message, $data, $config) {
    return $message;
}, 10, 3);

// Add custom field type
add_filter('mrf_register_field_types', function($types) {
    $types['custom'] = [
        'name' => 'Custom Field',
        'render' => function($field) {
            // Render field
        },
    ];
    return $types;
});
```

## Security

- All submissions are validated server-side
- CSRF protection via nonces
- Rate limiting per IP/form
- Honeypot fields
- Turnstile/hCaptcha support
- File upload restrictions (MIME, size, location)
- Sanitization and escaping

## License

GPL v2 or later

## Credits

Built with:
- React + TypeScript
- dnd-kit
- Zustand
- Zod
- Tailwind CSS