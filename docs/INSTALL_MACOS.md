# Install Athenaeum on a Mac

If you only want to try Athenaeum, [open the live demo](https://athenaeum-demo.redportstudio.com/) instead. No installation is needed.

This guide runs Athenaeum on your own Mac. You do not need Docker, a separate database server or a web hosting account. It opens in your usual browser, but the application and saved records live on your computer.

These steps are for local use or evaluation. For staff working on different computers or public booking, ask your IT contact to set up a proper server using the [Linux guide](INSTALL_LINUX.md) or [Docker instructions](../README.md#quick-start-docker).

## 1. Download Athenaeum

1. Open the [Athenaeum project page](https://github.com/jdpena1975/athenaeum).
2. Click the green **Code** button, then **Download ZIP**.
3. Open your Downloads folder in Finder and double-click the ZIP file if it has not already been extracted.
4. Move the extracted folder into **Documents** (or another folder you own and can back up). Rename it **athenaeum**. Open it and check that you can see `start-athenaeum.sh` and the `public` folder.

Keep the whole folder together. Do not move only the start script.

## 2. Install PHP (one time)

PHP is the free software that runs Athenaeum. On a Mac, the easiest way to install it is through Homebrew.

1. Open **Finder > Applications > Utilities > Terminal**. You can also press Command + Space, type "Terminal," then press Return.
2. Type the following, then press Return:

   ```sh
   php -v
   ```

   If it displays PHP version 8.3, 8.4 or 8.5, skip to **3. Start Athenaeum**. If Terminal says the command is not found, or shows an older version, continue here.

3. Visit [brew.sh](https://brew.sh/) for the official Homebrew installation instructions. Follow the installer and any **Next steps** it prints. If prompted to install Apple's Command Line Tools, let that finish. Homebrew may ask for your Mac login password; Terminal does not show characters as you type.
4. Open a new Terminal window and run:

   ```sh
   brew install php@8.5
   ```

5. When installation finishes, run `"$(brew --prefix php@8.5)/bin/php" -v`. It should show PHP 8.5. This version is tested with the native launcher.

No PHP website or paid service account is required. If your Mac is too old for current Homebrew support or you cannot install software on an organization-owned Mac, contact your IT support person rather than bypassing the restrictions.

## 3. Start Athenaeum

If you saved the folder in Documents as described above, copy these two lines into Terminal, pressing Return after each:

```sh
cd ~/Documents/athenaeum
PATH="$(brew --prefix php@8.5)/bin:$PATH" bash start-athenaeum.sh
```

If you used a different folder, type `cd ` (with a space after it), drag the Athenaeum folder from Finder into Terminal, and press Return. Then run the second command shown above. If you already have a supported PHP version and did not install Homebrew PHP in step 2, use `bash start-athenaeum.sh` instead.

Keep the Terminal window open while Athenaeum is running. The PATH command above selects the PHP version just for this launch. It does not change your system-wide PHP. If you skipped installing Homebrew PHP because an appropriate version was already installed, run `bash start-athenaeum.sh` without the PATH part.

Open Safari, Chrome or your usual browser and go to [http://127.0.0.1:8001](http://127.0.0.1:8001). This address means your own computer, not a public website.

## 4. First-time setup

1. The **Athenaeum Installer** page opens. Leave **Database Engine** set to **SQLite** and leave the prefilled **SQLite File Path** unchanged.
2. Click **Test Connection**. If the test succeeds, click **Save and Initialize**.
3. On **First-Time Setup**, enter your name, an email address you use, and a strong password that meets the on-screen rules. Confirm the password and choose **Create Admin Account & Continue**.
4. The administrator area opens. Review your institution's name, reading room settings and access options before adding records. The [manual](USER_MANUAL.md) explains the application.

Use your own password. Do not use the public demo's sample login. No real records have to be entered to finish setup.

A fresh installation includes fictional sample records. Explore those first if you like. Before adding real archive records or sharing the system, use **Remove Sample Data** on the administrator dashboard to remove the sample accounts and bookings. Do not use a seeded demonstration as a public installation.

## 5. Open or close Athenaeum next time

To stop it, select the Terminal window and press Control + C. Closing the browser tab alone does not stop the application. To start it again, repeat step 3 and reopen the same browser address. Your records persist; the setup wizard should not run again.

## 6. Protect your records

With the default SQLite setup, keep the entire Athenaeum folder, especially `data/database.sqlite`, `archive-map/archive_inventory.db`, the configuration files and `public/uploads/`. Close Athenaeum before copying the folder to a private backup location. Do not delete or overwrite your existing installation when updating. Keep backups secure and verify you can restore them.

The local launcher is intended for use on the computer where it runs. Do not forward port 8001 through your router or make it publicly reachable.

## If something goes wrong

- **"php: command not found":** repeat step 2; open a new Terminal window after installing Homebrew.
- **"Extension pdo_sqlite is not enabled":** confirm you are using the PHP installed with Homebrew. Run `php -m` and check for `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo` and XML support. Ask IT if a different PHP installation is being selected.
- **Browser cannot connect:** check that the Terminal window is still running. If port 8001 is already in use, stop this launch and run the same start command with `8002` at the end, then open [http://127.0.0.1:8002](http://127.0.0.1:8002).
- **Cannot save records:** make sure the Athenaeum folder is somewhere you can write to, such as your Documents folder, and not inside the downloaded ZIP or a read-only location.

[Return to the project page](../README.md)
