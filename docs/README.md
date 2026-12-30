# SiteKeycard: documentation

Connects an AI app to a WordPress site with an auth key, and gives it everything an administrator can do. By [Bijoy](https://bijoydev.vercel.app), GPL-2.0-or-later. Version 1.0.0.

**State:** all steps of the [plan](plan.md) are built and tested on a local site. Version 1.0.0 is on the [releases page](https://github.com/bijoycodes/SiteKeycard/releases). A full chat with an AI app, and the sign-in with the real AI apps in the browser, are still to be tested on a live site.

| Document | For |
| -------- | --- |
| [connect.md](connect.md) | Making a key, connecting an AI app on the computer or in the browser, common problems |
| [log.md](log.md) | What the log shows, what it hides |
| [tools.md](tools.md) | What the AI can do, the protection, what to know before a live site |
| [plan.md](plan.md) | Feature plan and build order |
| [architecture.md](architecture.md) | Files, classes, how the plugin starts |
| [development.md](development.md) | Setup, React screens, rules |
| [release.md](release.md) | Making the release zip |
| [changelog.md](changelog.md) | Changes per version |

All documentation of this plugin lives in this folder. Two files are outside it: [README.md](../README.md), the first page people see on GitHub, and `readme.txt`, the information in the WordPress format (`composer export` checks its version). Update the documents in the same change as the code.

The pictures for the first page are in `images/`. They show a made-up shop. Never use a picture with a real key, site or customer.
