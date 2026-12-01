<div align="center">
  <a href="https://vera-tag.com">
    <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="250">
  </a>

  <h1>AI content disclosures, seamlessly connected to Grav.</h1>

  <p>
    The official <strong>vera[tag] Grav plugin</strong> by <strong>Kladero GmbH</strong>.<br>
    Synchronize disclosure data from vera[tag], manage your integration in the Grav admin,
    and deliver language-aware AI content disclosures to your visitors.
  </p>

  <p>
    <a href="https://vera-tag.com"><strong>Explore vera[tag]</strong></a>
    &nbsp;·&nbsp;
    <a href="#getting-started"><strong>Get started</strong></a>
    &nbsp;·&nbsp;
    <a href="#build-from-source"><strong>Build from source</strong></a>
    &nbsp;·&nbsp;
    <a href="#how-it-works"><strong>How it works</strong></a>
  </p>

  <p>
    <img alt="Release 1.0.0" src="https://img.shields.io/badge/release-1.0.0-0066FF?style=flat-square">
    <img alt="Grav 2.2.35" src="https://img.shields.io/badge/Grav-2.2.35-221E1F?style=flat-square&logo=grav&logoColor=white">
    <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white">
    <img alt="License GPL version 2 or later" src="https://img.shields.io/badge/license-GPLv2%2B-002255?style=flat-square">
    <img alt="Source available" src="https://img.shields.io/badge/source-available-10B981?style=flat-square">
  </p>
</div>

![vera[tag] for Grav — product overview](docs/images/veratag-grav-banner.png)

> **Disclosure data belongs in one place.** Manage your AI content disclosures in the vera[tag] platform; let the Grav plugin take care of synchronization and delivery on your site.

---

## At a glance

| Capability | Description |
| :-- | :-- |
| **Centralized disclosure management** | Connect a Grav site to its corresponding vera[tag] channel. |
| **Automatic synchronization** | Fetch current disclosure data every 45 minutes through the Grav scheduler. |
| **Optional push updates** | Receive authenticated changes from vera[tag] without waiting for the next scheduled pull. |
| **Language-aware delivery** | Use the active Grav language or the visitor's preferred languages, according to the configured mode and available disclosure translations. |
| **Content visibility** | Review synchronized content, disclosure-related issues and render-script status. |
| **Integrated administration** | A **vera[tag]** entry in the Admin2 sidebar with its own pages and setup checklist. |

### Explore the admin experience

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/grav-general.png" alt="vera[tag] General page showing the channel and connection overview" width="100%"><br>
      <strong>01 — General</strong><br>
      <sub>Connection overview, channel information, and synchronization status.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/grav-content.png" alt="vera[tag] Content page with synchronized content and disclosure information" width="100%"><br>
      <strong>02 — Content</strong><br>
      <sub>Content overview, disclosure status, and render-script information.</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/grav-synchronization.png" alt="vera[tag] Synchronization page showing pull and push activity" width="100%"><br>
      <strong>03 — Synchronization</strong><br>
      <sub>Latest pull and push activity, with status and diagnostics.</sub>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/grav-settings.png" alt="vera[tag] Settings page with plugin configuration" width="100%"><br>
      <strong>04 — Settings</strong><br>
      <sub>API connection, domain verification, optional push, language preferences, and plugin setup status.</sub>
    </td>
  </tr>
</table>

---

## Getting started

### Requirements

| For a Grav installation | Requirement |
| :-- | :-- |
| **Grav** | **2.2.35** (exactly this version), with the Admin2 and API plugins |
| **PHP** | **8.4** (the plugin declares `>=8.4.0 <8.5.0`) with the `curl`, `json`, `pdo`, `pdo_sqlite` and `sodium` extensions |
| **Server** | A working HTTPS site, outbound HTTPS, shell access and a cron job |
| **Admin account** | A super administrator, or a user with the **Manage vera[tag]** permission (`api.veratag.manage`) |
| **vera[tag]** | A vera[tag] account, a Grav-enabled channel, and an API key |
| **Channel verification** | Follow the domain-verification instructions in the vera[tag] platform |

No separate database server is needed, and an installed site needs neither Node.js nor Composer.

### 1. Install the plugin

1. Download the release ZIP from the [GitHub releases page](https://github.com/kladero/veratag-grav-plugin/releases).
2. Extract its single `veratag/` folder to `user/plugins/veratag/`.
3. Clear the Grav cache:

```bash
php bin/grav clearcache
```

The plugin is enabled by default.

### 2. Prepare the server (one-time)

The plugin cannot change your Grav system configuration, cron or web server itself:

| Step | Automatic? | What to do |
| :-- | :-- | :-- |
| Canonical site address | **Manual** | Set `custom_base_url` (below). |
| Private storage | **Automatic** | Created under `user/data/veratag/`. |
| Scheduled synchronization | **Manual** | Add the cron entry below. |
| `Authorization` header for push | **Manual** | Only needed for push. See [step 4](#4-choose-your-synchronization-setup). |
| Public routes | **Check** | Requests to the verification file and the push receiver must reach Grav. |

Set the absolute public address of your site in `user/config/system.yaml`, including the installation subpath if there is one:

```yaml
custom_base_url: 'https://www.example.com'
```

Run the Grav scheduler every minute, as the web server user, with PHP 8.4. `php bin/grav scheduler -i` prints the cron entry for your installation. Add `--env=<host>` so that the scheduler uses the same environment as your web requests, also on single-site installations:

```cron
* * * * * cd /path/to/grav && php bin/grav scheduler --env=www.example.com 1>> /dev/null 2>&1
```

> **Important:** Stored data belongs to one combination of `custom_base_url` and Grav environment. If the cron job uses a different environment than your web requests, they work on different data. If you later change the site address or the environment, connect the channel again.

### 3. Connect your vera[tag] channel

1. Open **vera[tag]** in the Admin2 sidebar.
2. Follow the connection instructions in the [vera[tag] platform](https://vera-tag.com) to obtain the API key for your channel.
3. Complete domain verification under **Settings** as instructed by the platform. The plugin serves the verification resource at `/.well-known/veratag-verify-<token>.txt`.
4. Save the API key under **Settings**. Saving the key starts the first pull synchronization.
5. Check **General** or **Synchronization** to confirm that the first pull succeeded.

The **Extension setup** section in **Settings** shows whether the scheduler ran within the last two minutes, and whether a push authorization header and a verification request have been observed. **Check setup again** refreshes it.

### 4. Choose your synchronization setup

**Pull synchronization is the standard connection mechanism.** It runs when you save the API key, when you start it manually in the admin, and every 45 minutes through the scheduler.

For more immediate updates, you can **optionally configure push synchronization** in Settings. When it is enabled and configured, the platform sends authenticated updates to `POST /veratag/v1/push-api/receive`. This endpoint must be reachable from the platform, without redirects.

<details>
<summary><strong>Push returns 401 Unauthorized? The <code>Authorization</code> header must reach PHP</strong></summary>

The platform authenticates each push with `Authorization: Bearer <secret>`. Some web-server, proxy and CGI/FastCGI setups drop this header, and the receiver then answers `401`. For Apache, one of the following in the virtual host or `.htaccess` forwards it:

```apache
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

or

```apache
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1
```

Behind a reverse proxy, make sure the proxy passes the header on unchanged.

</details>

### 5. Choose the disclosure language

After the first successful synchronization, **Settings** offers the visitor disclosure language:

- **Visitor-preferred:** follow the languages of the visitor's browser.
- **Site-preferred:** use the active Grav language. A site without Grav's multilanguage configuration has none, so the fallback language is used.

In both cases the configured fallback language is used when no suitable translation is available. A disclosure is shown only when its texts include the fallback language.

### 6. Review the result

Use the **Content** page to review synchronized content and disclosure state. On your site, the plugin supplies the disclosure data registered for that page's address, and the vera[tag] render script draws the disclosures for visitors. If nothing appears, check on the **Content** page that the page URL matches and that the render script was fetched successfully.

![Example of a vera[tag] disclosure displayed on a Grav site](docs/images/grav-frontend.png)

> **Caching:** The HTML pages the plugin processes are sent with `Cache-Control: private, no-store, max-age=0`, because their content can differ per visitor language and changes with synchronization. Do not configure a proxy or CDN to cache them anyway.

---

## How it works

The Grav plugin connects your site to the matching vera[tag] channel. Disclosure information is managed in the vera[tag] platform, synchronized into Grav, and used to render the relevant disclosures for visitors.

```mermaid
flowchart TD
    A["vera[tag] platform<br/>Channel & disclosure configuration"]
    B["Scheduled pull<br/>Grav → vera[tag]"]
    C["Optional authenticated push<br/>vera[tag] → Grav"]
    D["Grav plugin<br/>Private disclosure storage"]
    E["Page request<br/>Match content & language"]
    F["Frontend renderer<br/>Visitor-facing disclosures"]

    A --> B
    A --> C
    B --> D
    C --> D
    D --> E
    E --> F

    classDef platform fill:#002255,color:#fff,stroke:#002255;
    classDef process fill:#F0F6FF,color:#002255,stroke:#99C2FF;
    classDef output fill:#0066FF,color:#fff,stroke:#0066FF;
    class A platform;
    class B,C,D,E process;
    class F output;
```

**Behind the scenes:**

1. **Connect** — An administrator saves the channel API key and configures domain verification.
2. **Synchronize** — The Grav scheduler periodically fetches disclosure data; an optional authenticated push endpoint accepts platform-originated changes.
3. **Store** — The plugin keeps disclosure and synchronization records in its own SQLite database under `user/data/veratag/`.
4. **Resolve** — When Grav has generated a page, the plugin selects the disclosure data for that address and determines the language according to the configured mode.
5. **Render** — The plugin adds the disclosure data to `<head>` and, before `</body>`, the render script served from your own origin.

Only successful HTML page responses to `GET` requests are processed, and only pages with matching disclosures are changed.

**Disconnecting** under **Settings** asks the platform to remove the push configuration, then deletes the locally stored disclosures, credentials, settings, verification token and render scripts. If the platform cannot confirm the removal, the admin tells you. Disconnect **before** removing the plugin: deleting the plugin folder does not delete `user/data/veratag/`.

For further implementation detail, inspect [`src/php/Features/`](src/php/Features/) and [`src/php/Persistence/`](src/php/Persistence/).

---

## Built for transparency

This repository contains the **readable PHP implementation**, the **React/TypeScript admin UI source**, the **public release builder**, and a **version-locked npm dependency graph**.

| What you can inspect | Where |
| :-- | :-- |
| Events, routes and page processing | [`veratag.php`](veratag.php) |
| Admin2 page | [`admin-next/pages/veratag.js`](admin-next/pages/veratag.js) |
| Admin API, synchronization, push receiver and page delivery | [`src/php/Features/`](src/php/Features/) |
| Boundaries to Grav | [`src/php/Host/`](src/php/Host/) |
| Communication with vera[tag] | [`src/php/Backend/`](src/php/Backend/) |
| Storage, encryption and database | [`src/php/Persistence/`](src/php/Persistence/) |
| React admin UI and styles | [`src/ui/admin/`](src/ui/admin/) |
| Public, standalone ZIP builder | [`scripts/build-zip-release.mjs`](scripts/build-zip-release.mjs) |
| Third-party dependencies and licenses | [`package-lock.json`](package-lock.json) · [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) |

### Security and service boundaries

- The plugin communicates with the vera[tag] backend over **HTTPS** with certificate verification, at an address fixed when the release is built, and does not follow redirects.
- The API key and the push credential are stored **encrypted** (libsodium). The encryption key is a file in the same private directory under `user/data/veratag/`, so restrict access to that directory and its backups, and back it up as a whole. Keep `user/data` inaccessible from the web.
- Admin requests require a signed-in Grav API user with the **Manage vera[tag]** permission. The push receiver uses a separate credential check and an explicit enable switch.
- The plugin can serve a **publicly reachable verification file** so the platform can verify continued site control.
- Render scripts are stored in the private directory and served from your own origin through a dedicated route.
- An active connection requires the external vera[tag] service. It is **not** a standalone disclosure-management platform.

> **Handling credentials:** Never put real API keys, push secrets, verification tokens, or personal information in screenshots, GitHub issues, pull requests, or example configuration files.

Before deploying, also review the applicable vera[tag] service terms and privacy documentation provided by Kladero GmbH.

---

## Build from source

Want to verify the public source or create your own ZIP? The repository includes everything needed for the **public release build**.

### Prerequisites

- **Node.js 22.12 or newer**, with npm
- An internet connection for the initial npm dependency installation

The ZIP build itself needs neither Composer nor PHP.

### Build commands

```bash
# Install the exact dependencies from package-lock.json
npm ci

# Optional: lint the React/TypeScript admin UI
npm run lint:ui

# Compile the admin UI and create the ZIP
npm run zip:release
```

**Output**

```text
dist/
└── veratag-grav-plugin-<version>.zip
```

<details>
<summary><strong>What's inside the generated ZIP?</strong></summary>

```text
veratag/
├── veratag.php          # Plugin entry point
├── veratag.yaml         # Default configuration
├── blueprints.yaml      # Plugin metadata
├── permissions.yaml     # Admin permission
├── composer.json        # Composer package kladero/veratag-grav-plugin
├── admin-next/          # Admin2 page
├── src/php/             # PHP implementation
├── assets/              # Compiled admin UI, icons and logos
├── README.md
├── CHANGELOG.md
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

Extract the `veratag/` folder to `user/plugins/`, as described under [Install the plugin](#1-install-the-plugin).

</details>

<details>
<summary><strong>How reproducible is the release build?</strong></summary>

- `npm ci` installs dependency versions locked in `package-lock.json`.
- The Node.js ZIP writer uses a fixed entry order and fixed timestamps.
- Vite output can still vary with the Node/npm version, operating system, or toolchain environment. Match the original build environment when comparing release hashes.

</details>

### Repository map

```text
.
├── admin-next/                  # Admin2 page
├── assets/                      # Brand assets, icons, fonts + compiled admin UI
├── docs/                        # README images
├── scripts/                     # Standalone public release builder
├── src/
│   ├── php/                     # Plugin implementation (PHP)
│   └── ui/admin/                # React + TypeScript + Vite
├── blueprints.yaml              # Plugin metadata
├── CHANGELOG.md                 # Release notes
├── composer.json                # Composer package definition
├── permissions.yaml             # Admin permission
├── veratag.php                  # Plugin entry point
├── veratag.yaml                 # Default configuration
├── package.json                 # Build scripts and plugin version
├── package-lock.json            # Locked npm dependency graph
├── LICENSE
├── TRADEMARKS.md
└── THIRD_PARTY_NOTICES.txt
```

---

## FAQ

<details>
<summary><strong>Is a vera[tag] account required?</strong></summary>

Yes. The plugin connects a Grav site to a channel on the external vera[tag] platform. You need the relevant channel and API key to synchronize disclosures.

</details>

<details>
<summary><strong>Do I need to enable push synchronization?</strong></summary>

No. Pull synchronization runs independently. Push synchronization is an optional mechanism for receiving platform changes more directly.

</details>

<details>
<summary><strong>Do disclosures update automatically?</strong></summary>

Yes, once the cron job for the Grav scheduler is in place. The plugin pulls the disclosures every 45 minutes. Push updates arrive without it, once push is enabled and configured.

</details>

<details>
<summary><strong>Does my Grav server need Node.js or Composer?</strong></summary>

No. The admin UI ships already compiled, and the release ZIP runs without installing dependencies. Node.js is only needed to rebuild it from source.

</details>

<details>
<summary><strong>Does the plugin change my page files?</strong></summary>

No. It adds disclosure data and the render script to the delivered HTML; your content is not modified.

</details>

<details>
<summary><strong>The vera[tag] entry is missing in the sidebar. Why?</strong></summary>

Check that you use Admin2, that the plugin folder is `user/plugins/veratag/`, that the plugin is enabled, and that your user is a super administrator or has the **Manage vera[tag]** permission.

</details>

<details>
<summary><strong>Does it work with other Grav versions?</strong></summary>

No. Version 1.0.0 requires Grav 2.2.35 and PHP 8.4.

</details>

<details>
<summary><strong>What happens if my plugin version is no longer supported?</strong></summary>

The admin UI checks compatibility with the vera[tag] backend. When the backend reports an unsupported version, the plugin shows an update-required screen instead of the normal pages.

</details>

---

## Contributing and reporting issues

Source transparency is an important part of vera[tag]. You can inspect the implementation, reproduce the release build, and use this repository to discuss code-level issues or potential improvements. Please [open an issue](https://github.com/kladero/veratag-grav-plugin/issues) for bug reports. See [`CHANGELOG.md`](CHANGELOG.md) for release notes.

For a useful report, include your Grav and PHP versions, the vera[tag] plugin version, the affected screen or feature, and steps to reproduce the problem. **Redact all credentials and personal data.**

**Security issues:** Please report suspected vulnerabilities privately to Kladero GmbH through the [official company website](https://kladero.com), rather than publicly disclosing exploit details in an issue.

## Licensing and trademarks

The Grav plugin is published under the **GNU General Public License, version 2 or later**. See [`LICENSE`](LICENSE) for the complete license text. Grav itself is a separate product with its own license.

Additional details:

- [`THIRD_PARTY_NOTICES.txt`](THIRD_PARTY_NOTICES.txt) lists relevant third-party components and their licenses.
- [`TRADEMARKS.md`](TRADEMARKS.md) explains the trademark and branding status of **vera[tag]** and **Kladero**.
- The plugin is an integration with the separately operated vera[tag] service. Publishing the plugin source does not mean that the service itself is part of this repository.

---

<div align="center">
  <img src="docs/images/vera-tag-wordmark.svg" alt="vera[tag]" width="155">
  <p><strong>Content transparency, connected.</strong></p>
  <p>
    Developed and maintained by <a href="https://kladero.com"><strong>Kladero GmbH</strong></a>.<br>
    <a href="https://vera-tag.com">vera-tag.com</a>
  </p>
</div>
