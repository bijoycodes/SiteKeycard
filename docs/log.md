# Log

The tab **Log** shows what your AI apps did on the site, newest first.

| Part | What |
| ---- | ---- |
| Tool | What the AI used, for example "Write file". "Change" means that it can have changed something, "Error" that it did not work |
| Request | What you asked, in one sentence |
| Below it | The file, address, code or command |
| Time and key | When, and which of your keys was used |
| Open a line | What the AI sent, what came back, how long it took, and which AI app |

You can search, show only changes or only errors, and clear the log.

## Good to know

- **The request is written by the AI.** The site does not see your chat, so every tool that changes something asks the AI for one sentence about it. Tools that only read do not ask for it.
- "Change" for PHP and commands means that they can change something. The log cannot know whether they did.
- The name of the app comes from the app itself.
- A new connection gives one line per hour at most, until the app does something.
- A call that is refused before it starts, for example with a missing field, is not in the log.
- Passwords, tokens and keys are hidden as far as they can be recognized. The content of files that the AI opens with "Read file" is left out. Other personal data, such as names in orders, can be in it.
- Long texts are cut. Lines are removed after 30 days, and there are at most 5,000.
