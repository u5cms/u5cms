# u5CMS 12.10.29

## Publish a document under its own filename

Open a D object's upload window and select **Keep filename** next to the upload limit. Choose a file, optionally edit the name before its extension and select **Publish file**. The spelling and case of the original extension are retained. The installation's backend upload extension list and PHP upload limits apply.

All D objects on one installation share the public folder `r/F/`. Anyone with the link can retrieve the file, including when the page that links to it requires a login. Publish only material intended for public download. Replacing a published name updates every link to that name. The window asks for confirmation when the name is already in use.

After publication, use **Copy URL** for a direct link or **Copy code** for a link in u5CMS page source. The list of published files lets you retrieve either value again. For example, the page source for a site installed at the web root can contain:

```html
[h:]<a href="/r/F/User%20guide.pdf">User guide.pdf</a>[:h]
```

The normal language-specific D upload and the form-upload cleaner retain their existing behaviour. Named files have an installation-wide lifetime independent of the D object used to open the window. The backend creates the public directory on first publication. Hosts serving static files directly should apply the directory's download headers in that static-file service too.
