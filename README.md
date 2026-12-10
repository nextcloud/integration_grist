# SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
# SPDX-License-Identifier: AGPL-3.0-or-later

# Grist Integration 

![Smart picker screenshot](img/screenshot1.png)
![Link preview screenshot](img/screenshot2.png)

The Grist integration connects Nextcloud to a self-hosted or vendor-hosted Grist account, providing a 
	unified search provider and a smart picker component for documents.

## Settings
The connection is configured in the "Connected Accounts" personal settings section. You'll need the URL of your Grist instance and an API that can be created in the Profile settings of your Grist account.

## Audit log

When the **admin_audit** app is enabled, the app writes these actions to the audit log. On Nextcloud 36 and later, the operation is in the `data.operation` field of the entry.

| Operation | Logged when |
|---|---|
| `integration_grist.account.connected` | A user saved a Grist API token. The user ID and the Grist URL are logged, never the token. |
| `integration_grist.account.disconnected` | A user cleared their Grist API token. |
