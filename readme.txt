=== Formulário de Contato Grupo Perussi ===
Contributors: marcosperussi
Tags: contact form, form builder, whatsapp, email, lgpd
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Contact form builder that sends every submission to multiple e-mail addresses and WhatsApp numbers, with optional attachment, so a message is never missed.

== Description ==

**Formulário de Contato Grupo Perussi** lets you build contact forms right in the WordPress admin and decide, for each form, who receives the submissions.

**Features**

* **Form builder in the admin:** create as many forms as you need, each with its own shortcode, such as `[formulario_contato id="1"]` or `[formulario_contato slug="contato"]`.
* **Custom fields:** add, remove and reorder fields — short text, e-mail, phone/WhatsApp, long text, dropdown (select), single choice (radio), multiple choice (checkbox), number, date, URL and an LGPD consent checkbox. Each field has a label, slug, placeholder, required flag and options list where applicable.
* **Sender and recipients per form:** sender name and e-mail, multiple recipient e-mail addresses, plus optional Cc and Bcc. The e-mail subject supports placeholders such as `{formulario}`, `{site}` and any field name, for example `{nome}`.
* **WhatsApp delivery:** register one or more WhatsApp numbers per form and each submission is also sent as a WhatsApp summary through your own WhatsApp API/CRM endpoint, with an optional support-ticket queue.
* **Optional attachment per form:** turn the upload field on or off, set the maximum size in MB and the allowed extensions. The file is attached to the e-mail and linked in the WhatsApp message.
* **Nothing gets lost:** every submission is stored in the admin under "Envios Recebidos" (Received submissions), with e-mail and WhatsApp delivery status, detail view, delete and CSV export — even if e-mail or WhatsApp delivery fails.
* **Reply-To** is set to the visitor's e-mail address when the form has an e-mail field.
* **Anti-spam honeypot** and nonce protection, with clear validation messages in Brazilian Portuguese.
* Clean, responsive form layout that fits any theme. Assets only load on pages that contain a form.
* A ready-to-use "Contato" example form (name, e-mail, WhatsApp, subject, message and LGPD consent) is created on activation.

The admin interface and the visitor-facing messages are in Brazilian Portuguese.

== External services ==

This plugin can optionally send submission summaries to a WhatsApp API endpoint that **you** configure in Formulários de Contato > Configurações (Settings). The default endpoint is the Grupo Perussi CRM at `https://atendimento.grupoperussi.cloud/backend/api/messages/send`, but you can change the URL and token to your own service, or disable WhatsApp delivery entirely.

When WhatsApp delivery is enabled and a form has WhatsApp numbers registered, the plugin sends the following data to that endpoint for each submission: the destination number, the visitor's name (when provided), a text summary of the submitted fields, the attachment download link (when present) and, optionally, a support-ticket queue number. Authentication uses a Bearer token that you provide; it is stored in your site's database and never displayed.

No data is sent anywhere when WhatsApp delivery is disabled or when a form has no WhatsApp numbers. E-mail delivery uses your own WordPress mail setup (`wp_mail`).

== Installation ==

1. Upload the plugin ZIP in Plugins > Add New > Upload Plugin, or unzip it into `/wp-content/plugins/`.
2. Activate the plugin. An example "Contato" form is created automatically.
3. Go to Formulários de Contato > Formulários, edit the form, set the sender, recipient e-mails and WhatsApp numbers, and adjust the fields.
4. If you use WhatsApp delivery, paste your API token in Formulários de Contato > Configurações.
5. Paste the shortcode, for example `[formulario_contato id="1"]`, into any page or post.

== Frequently Asked Questions ==

= How do I receive submissions on more than one e-mail address? =

Edit the form and list one e-mail address per line under "E-mails que recebem" (recipient e-mails). Every address receives every submission. Cc and Bcc lists work the same way.

= How does WhatsApp delivery work? =

Register one or more numbers (with area code) on the form, then configure the API URL and Bearer token under Configurações. Each number receives a WhatsApp summary of the submission. Brazilian numbers get the country code 55 added automatically.

= Can visitors send an attachment? =

Yes, if you enable "Permitir anexo" on that form. You choose the maximum size and the allowed extensions. The file is attached to the e-mail and linked in the WhatsApp message and in the stored submission.

= What happens if e-mail or WhatsApp delivery fails? =

The submission is still saved under "Envios Recebidos", with the delivery status of each channel, so you can read it in the admin.

= Does deactivating the plugin delete my forms and submissions? =

No. Forms, settings and submissions are kept in the database.

== Changelog ==

= 1.1.0 =
* New "Arquivo (anexo)" field type in the form builder: add a file-upload field anywhere in the form, with its own label and required flag. Size limit and allowed extensions come from the form's attachment settings. The file is attached to the e-mail, linked in the WhatsApp message and stored with the submission.

= 1.0.1 =
* Fix: a duplicated Brazilian country code pasted from the phone history (e.g. +55 55 17 99999-9999) is now corrected automatically, both in the WhatsApp recipient numbers and in phone/WhatsApp fields filled by visitors. Legitimate numbers with area code 55 are kept intact.

= 1.0.0 =
* First release: form builder with custom fields, multiple e-mail and WhatsApp recipients per form, optional attachment, stored submissions with CSV export and LGPD consent field.
