Cursor Platform
===============

Community Cursor CLI platform bridge for Symfony AI.

Workspace
---------

By default the CLI runs in an empty sandbox where reading, writing, shell commands, web
fetching and MCP tools are denied.

Setting a `workspace` removes this protection: the CLI then has the permissions configured in
that directory. Its `ask` mode alone still runs shell commands and reads files outside of the
workspace, so never combine a `workspace` with input you do not trust.

The sandbox relies on the permission rules of the CLI, not on an operating system sandbox.

Cursor Documentation
--------------------

 * [Headless CLI](https://cursor.com/docs/cli/headless)
 * [CLI Permissions](https://cursor.com/docs/cli/reference/permissions)

Resources
---------

 * [Symfony AI](https://github.com/symfony/ai)
