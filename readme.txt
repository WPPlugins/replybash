=== ReplyBash AI Chat ===
Contributors: replybash, hyyashu
Tags: chatbot, ai chatbot, live chat, customer support, lead generation
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An AI chatbot that answers visitors from your website's content, captures leads and hands chats to your team.

== Description ==

ReplyBash reads your website and files and answers visitors' questions in a chat on every page, with links to its sources. When it can't help, it takes the visitor's details or passes the chat to your team.

This plugin adds your ReplyBash agent to your WordPress site without touching code:

* **Connect in one click.** Sign in to ReplyBash, pick your agent and approve. Or paste your agent key.
* **Choose where the chat shows.** Every page, every page except some, or only some. Hide it from your own team.
* **Light on your pages.** The chat script loads after your page, and the chat itself only when a visitor is about to use it.

What your agent does, set up in your ReplyBash dashboard:

* **Answers from your content.** It learns your pages, PDF, Word, text and CSV files, and cites the page it used.
* **Captures leads.** It asks for contact details at the right moment and emails your team, or sends them to your own webhook.
* **Collects requests.** Forms you build for quotes, callbacks and support requests, right inside the chat.
* **Hands chats to your team.** Take over any chat from the inbox, reply and hand it back to the AI.
* **Shows what customers ask.** Top questions, the ones it couldn't answer, and ratings on every reply.
* **Speaks your visitors' language.** It replies in the language they write in.

The chat's look, greeting and starter questions are set in your ReplyBash dashboard. There is a free plan; paid plans add more messages, pages and agents.

== External services ==

This plugin connects to ReplyBash (https://replybash.com), the service that runs the AI agent. It is needed for the chat to work.

* **On every page the chat shows on**, visitors' browsers load the chat script from ReplyBash (https://replybash.com/embed.js). The script sends the page address and, when the visitor uses the chat, their messages, any files they attach and any details they enter to ReplyBash.
* **When you click Connect**, your browser goes to ReplyBash with this site's address, and comes back with your agent's public key.

Terms of Service: https://replybash.com/terms
Privacy Policy: https://replybash.com/privacy

== Installation ==

1. Install and activate the plugin.
2. Go to Settings › ReplyBash and click Connect.
3. Sign in to ReplyBash (or create an account), pick your agent and approve.

== Frequently Asked Questions ==

= Do I need a ReplyBash account? =

Yes. You can create one for free from the plugin's settings page.

= The chat doesn't show. =

Check that "Show the chat" is on and that the page is included. If you entered the key manually, add your site's domain under Embed › Allowed domains in ReplyBash. Caching and "combine JavaScript" plugins can break the script: exclude replybash.com/embed.js from them.

= Can I open the chat from my own button? =

Yes, with the JavaScript API: `replybash("open")`. See https://replybash.com/docs/javascript-api.

= Does it slow my site down? =

The script is deferred and loads in the footer; the chat window loads only when a visitor is about to open it.

== Screenshots ==

1. The chat on your site answers from your own pages and suggests what to ask next.
2. When a visitor wants a quote or a callback, the agent asks for their details right in the chat.
3. Settings › ReplyBash: connect your agent in one click, or paste its key.
4. Choose which pages show the chat, and hide it from your own team.

== Changelog ==

= 1.2.0 =
* Page rules work for addresses in every alphabet, like /über-uns or /من-نحن, typed or pasted.
* Page rules work with plain permalinks (/?page_id=12): use the page's slug, or paste its address.
* With plain permalinks, the rule / now means the front page only. It used to match every page, and 1.1.0 saved a pasted /?page_id=12 as /, so check your list after updating. For every page, choose "Every page" or use /*.
* "Connected" no longer comes back each time you save the settings.
* On a network, deleting the plugin removes its settings from every site.

= 1.1.0 =
* Talks to replybash.com out of the box.
* Settings point to Embed, the page's new name in ReplyBash.

= 1.0.0 =
* First release: Connect or manual key, where the chat shows, identify logged-in users.

== Upgrade Notice ==

= 1.2.0 =
Page rules now match addresses with letters like ü, Arabic or Hindi, and work with plain permalinks. Rules that never matched before start to work. With plain permalinks, a rule / now means the front page only, not every page: check your list.

= 1.1.0 =
First release on WordPress.org.
