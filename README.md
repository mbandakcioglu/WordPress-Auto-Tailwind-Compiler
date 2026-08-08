# Wordpress Auto Tailwind Compiler

> **NPM-free, refresh-driven Standalone Tailwind CSS v4 compiler for WordPress themes.**

[![WordPress](https://img.shields.io/badge/WordPress-5.5%2B-blue.svg)](https://wordpress.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4.0%2B-38bdf8.svg)](https://tailwindcss.com)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**WP Auto Tailwind Compiler** is a lightweight, zero-dependency WordPress plugin that automatically compiles Tailwind CSS v4 directly inside your WordPress environment without requiring Node.js, NPM, Webpack, or Build scripts.

![WP Auto Tailwind Compiler Settings Preview](assets/settings-preview.png)

---

## 💡 For Custom Theme Developers

If you are developing a custom WordPress theme, **WP Auto Tailwind Compiler** completely eliminates the need for Node.js build pipelines, `package.json`, or committing heavy `node_modules` folders to your theme repository.

### Why Custom Theme Developers Love This Plugin:
- 🚀 **Zero-Setup Environment**: Team members or clients can clone your theme repository, activate this plugin, and immediately start developing without running `npm install` or `npm run watch`.
- 📁 **Clean Theme Repositories**: Keep your custom theme codebase clean and lightweight by eliminating NPM configuration overhead and build scripts.
- 🎯 **Theme-Agnostic Flexibility**: Works with any custom theme directory structure. Simply select your source `input.css` file from the auto-scanned theme files dropdown.
- 🎨 **Dynamic `@theme` Customization**: Easily prototype or adjust design system tokens (colors, fonts, radii) directly from WP Admin without modifying source CSS files.

---

## ✨ Features

- 🚀 **NPM & Node.js Free**: Uses the official Standalone Tailwind CSS CLI executable binary.
- ⚡ **Refresh-Driven Local Auto-Compile**: Automatically re-compiles `main.css` when you refresh your browser in local development environments (`.local`, `.test`, `localhost`, etc.).
- 📁 **Active Theme CSS Picker**: Auto-scans your active theme for `.css` files and provides a 1-click dropdown selector in WP Admin.
- 🎨 **Custom `@theme` & Design System UI**: Define custom `@theme` rules, `:root` CSS variables, `@layer base`, and `@layer utilities` directly from WP Admin without modifying source files.
- 🔘 **1-Click "Compile Now" Button**: Trigger instant compilation on-demand in local, staging, or production environments.
- 🖥️ **Cross-Platform & Multi-OS Support**: Automatic binary detection for macOS, Linux, and Windows.
- 🛠️ **Custom CLI Executable Path**: Override the binary path to use any custom or updated Tailwind CLI version (e.g. v4.5+ or v5).
- 🏷️ **Dynamic Version Detection**: Displays the exact active Tailwind CLI version (`v4.3.3`) in the System Status panel.
- 🔒 **Production Safe**: 0ms performance overhead for visitors on live production sites.

---

## 📋 Requirements

- **WordPress**: 5.5 or higher
- **PHP**: 7.4 or higher (`exec` or `shell_exec` enabled)
- **Active Theme**: A theme containing a Tailwind input CSS file (e.g. `assets/css/src/input.css` containing `@import "tailwindcss";`).

---

## 📦 Installation

1. Download or clone this repository into your WordPress plugins directory:
   ```bash
   cd wp-content/plugins/
   git clone https://github.com/mbandakcioglu/WordPress-Auto-Tailwind-Compiler.git
   ```
2. Go to **WP Admin > Plugins** and click **Activate** under **WP Auto Tailwind Compiler**.
3. Navigate to **WP Admin > Settings > Tailwind Compiler** to configure your setup.

---

## ⚙️ Configuration & Usage Guide

### 1. Basic Theme Setup

1. In your active theme, create a source CSS file (e.g. `assets/css/src/input.css`) with:

```css
@import "tailwindcss";
```

2. **Zero PHP Code Required**: The plugin automatically handles compiling and enqueuing the output CSS file (`main.css`) onto your site's frontend with dynamic cache-busting (`?v=<mtime>`) versioning! You do not need to add any code to your theme's `functions.php`.

### 2. Admin Settings Panel

Go to **Settings > Tailwind Compiler**:

- **Enable Auto-Compile**: Enable automatic per-request compilation in local dev mode.
- **Input CSS Path**: Select your source CSS file from the detected theme files dropdown or enter a custom path.
- **Output CSS Path**: Specify where the compiled CSS should be saved (Default: `assets/css/main.css`).
- **Minify Output**: Pass `--minify` flag to Tailwind CLI for compressed production output.
- **Custom `@theme` Config**: Add custom Tailwind v4 tokens, CSS variables, and layer rules.
- **Custom Executable Path**: Optionally set a path to a custom Tailwind CLI binary.

---

## 🎨 Custom `@theme` Example (Dark Mode & Tokens)

Paste the following in the **Tailwind Custom `@theme` Config** textarea to create custom design system tokens:

```css
@theme {
  --color-brand: #3b82f6;
  --color-brand-dark: #1d4ed8;
  --color-bg-page: #090d16;
  --color-bg-surface: #111827;
  --color-text-heading: #f9fafb;
  --color-text-body: #d1d5db;
}

@layer base {
  body {
    background-color: var(--color-bg-page);
    color: var(--color-text-body);
  }
  h1, h2, h3, h4, h5, h6 {
    color: var(--color-text-heading);
  }
}
```

---

## 🔌 Developer Hooks & Filters

Customize plugin behavior programmatically via WordPress filters:

```php
// Force local development mode detection on custom staging domains
add_filter( 'watc_is_local', function( $is_local ) {
    return true;
} );

// Override input CSS path
add_filter( 'watc_input_css_path', function( $path ) {
    return get_stylesheet_directory() . '/css/custom-input.css';
} );

// Override binary path to use a system-installed Tailwind CLI
add_filter( 'watc_binary_path', function( $path ) {
    return '/usr/local/bin/tailwindcss';
} );
```

---

## 🚀 Production vs. Local Development Workflow

- **Local Development Environment (`.local`, `.test`, `localhost`, etc.)**:
  Automatic per-request compilation is active. Simply edit your theme files or `@theme` config and refresh your browser. The plugin detects changes and compiles in the background (~400ms).

- **Production / Staging Environment**:
  Automatic per-request compilation is **disabled** to ensure **0ms performance overhead** for site visitors. When you update theme files or `@theme` settings in production, simply go to **WP Admin > Settings > Tailwind Compiler** and click the **"Compile Tailwind CSS Now"** button to trigger instant on-demand compilation.

---

## 🤝 Contributing

Contributions, issues, and feature requests are welcome! Feel free to check the [issues page](https://github.com/mbandakcioglu/WordPress-Auto-Tailwind-Compiler/issues).

---

## 📄 License

Distributed under the MIT License. See `LICENSE` for details.
