# u5CMS 12.10.30

## Public files in Special funcs

In PIDVESA, select **S → Special funcs**, then **public files** immediately below **form data**. The file manager works independently of D objects and language versions. No document object is needed.

The window lists all published files in `r/F/`, including their size and last modification time in UTC. Filter the list by filename, select a filename to retrieve its URL and u5CMS page-source link, or use **Download**. An empty folder is shown explicitly.

Under **Upload – keep filename**, choose a file, optionally edit the name before its extension and select **Publish file**. The spelling and case of the original extension are retained. The installation's backend upload extension list and PHP upload limits apply. A published name can only be replaced after explicit confirmation; if another upload has changed the destination in the meantime, review it again before replacing it.

Anyone with the link can download these files, including when the page that links to them requires a login. Publish only material intended for public download. Replacing a published name updates every link to that name.

Use **Copy URL** for a direct link or **Copy code** for a link in u5CMS page source. For example, a site installed at the web root can use:

```html
[h:]<a href="/r/F/User%20guide.pdf">User guide.pdf</a>[:h]
```

The backend creates `r/F/` on first publication. Named files have an installation-wide lifetime independent of objects. Standard D uploads, their language versions, rendering and the form-upload cleaner retain their existing behaviour. A previous `keepfilename.php` bookmark redirects to the public file manager. Public downloads are readable by separate static-file servers; hosts serving static files directly should apply the directory's download headers in that service too.
