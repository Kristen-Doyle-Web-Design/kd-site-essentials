# KD Site Essentials

WordPress plugin by Kristen Doyle Web Design, installed on every WPCare site. Adds the client portal box to the Dashboard plus security hardening. Replaces the old KD Care Plan Snippets plugin (activating this one switches the old one off). Client sites update from published Releases on this repo.

To publish an update: bump the `Version:` line in `kd-site-essentials.php`, push, then publish a Release with a matching tag (version 2.4.1 = tag `v2.4.1`). The "Build release zip" action checks the PHP for errors and attaches `kd-site-essentials.zip`, which is what sites install.

- Test every release on your own site before it goes out. It reaches every care plan site.
- Don't rename `kd-site-essentials.php` or the plugin folder. That deactivates it everywhere.
- Don't upload a zip to a release by hand, and don't mark releases as pre-release.
