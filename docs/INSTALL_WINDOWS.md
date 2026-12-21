# Install Athenaeum on Windows

If you only want to try Athenaeum, [open the live demo](https://athenaeum-demo.redportstudio.com/) instead. No installation is needed.

This guide gets Athenaeum running on your own Windows PC. You do not need Docker, a web hosting account, Git or a separate database server. You will use your usual browser, but the application and saved records live on your computer.

These instructions cover a typical 64-bit Windows PC. For an ARM-based PC, a computer managed by your employer, or a shared archive server, ask your IT support person for help. For shared or public use, see the [Linux guide](INSTALL_LINUX.md) or [Docker instructions](../README.md#quick-start-docker).

## 1. Download Athenaeum

1. Open the [Athenaeum project page](https://github.com/jdpena1975/athenaeum).
2. Click the green **Code** button, then **Download ZIP**.
3. Open File Explorer and go to **Downloads**. Right-click the downloaded ZIP file and choose **Extract All**, then **Extract**.
4. Move the extracted folder to **Documents** and rename it **athenaeum**. Open that folder and make sure you see `start-server.bat` and a folder named `public`.

Do not run the program from inside the ZIP file.

## 2. Install PHP (one time)

PHP is the free software that runs Athenaeum. You can keep it inside the Athenaeum folder, so you do not need to change your computer's system settings to find it.

1. Visit the [official PHP for Windows download page](https://www.php.net/downloads.php?os=windows&version=8.3). Choose **VS16 x64 Non Thread Safe**, then click **Zip**, for a current PHP 8.3 patch release (the same PHP series used by Athenaeum’s Docker setup). The non-thread-safe (NTS) build is suitable for local command-line use. The thread-safe ZIP works too. Do not download the source code, Debug Pack or Development package.
2. In File Explorer, right-click the PHP ZIP and select **Extract All**. After extracting, rename the folder containing `php.exe` to **php**. Move that folder inside your Athenaeum folder, so it looks like this:

   ```text
   Documents
     athenaeum
       start-server.bat
       public
       php
         php.exe
         ext
         php.ini-development
   ```

   If `php.exe` is inside another nested folder, move the actual folder containing the executable into place.

3. Windows PHP needs the matching Microsoft Visual C++ runtime. If it is not already installed, get the current **x64** Visual C++ Redistributable from [Microsoft's official download page](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist). Open the installer and follow its prompts. If your organization prevents installation, ask IT for help.

## 3. Configure PHP (one time)

You only need to do this once for a fresh PHP installation. In the `php` folder:

1. In File Explorer, turn on **View > Show > File name extensions** (on some versions of Windows, select **View > File name extensions**). This ensures you can see the complete filenames.
2. Right-click `php.ini-development`, choose **Copy**, then paste it in the same folder. Rename the copy to `php.ini`. If Windows asks whether to change the file extension, choose **Yes**.
3. Right-click `php.ini`, choose **Open with > Notepad**.
4. Press Ctrl + F and find `extension_dir`. Uncomment the Windows setting by removing its leading semicolon (`;`) and set its value to the full path of the **ext** folder. For example:

   ```ini
   extension_dir = "C:\Users\YOURNAME\Documents\athenaeum\php\ext"
   ```

   Use your actual folder path, not the example above. To get the exact path, open the **ext** folder in File Explorer, click the address bar, then press Ctrl + C. Paste the path between the quotation marks in Notepad.

5. Find each of these lines, and remove the semicolon at the beginning if it is present:

   ```ini
   extension=pdo_sqlite
   extension=sqlite3
   extension=fileinfo
   extension=mbstring
   ```

   Do not add a second copy of a line that is already enabled. Save with Ctrl + S and close Notepad.

6. To confirm PHP works, return to the Athenaeum folder in File Explorer. Click the address bar, type `cmd`, and press Enter. In the Command Prompt window, enter:

   ```bat
   php\php.exe -v
   php\php.exe -m
   ```

   The first command should display PHP 8.3. The second should list `pdo_sqlite`, `sqlite3`, `fileinfo`, `mbstring` and XML support. If it reports a missing DLL, check step 2 and the configuration above.

## 4. Start Athenaeum

Return to File Explorer, open your Athenaeum folder and double-click **start-server.bat**. Keep the small Command Prompt window open.

Open Edge, Chrome or your usual browser, then go to [http://127.0.0.1:8001](http://127.0.0.1:8001). This address points to your own computer. It is not a public website.

## 5. First-time setup

1. The **Athenaeum Installer** page opens. Leave **Database Engine** set to **SQLite** and the prefilled **SQLite File Path** unchanged.
2. Click **Test Connection**. If it succeeds, click **Save and Initialize**.
3. On **First-Time Setup**, enter your name, a real email address you use, and a strong password that meets the displayed rules. Confirm it, then select **Create Admin Account & Continue**.
4. Review your institution's name, reading room settings and access options before creating records. See the [manual](USER_MANUAL.md).

A fresh installation includes fictional sample records. Explore those first if you like. Before adding real archive records or sharing the system, use **Remove Sample Data** on the administrator dashboard to remove the sample accounts and bookings. Do not use a seeded demonstration as a public installation.

## 6. Use Athenaeum again

To stop it, click the Command Prompt window and press Ctrl + C. If it asks whether to terminate the batch job, type Y and press Enter. Closing the browser alone does not stop the application.

Next time, double-click `start-server.bat` again and visit the same browser address. Your records are saved between launches. You should not need to run the installer or create another administrator.

## 7. Protect your records

Keep the entire Athenaeum folder, including `data/database.sqlite`, `archive-map/archive_inventory.db`, the configuration files and `public/uploads/`. Close Athenaeum before copying the folder to a private backup location. Keep backups secure, and do not erase or overwrite your existing installation when updating.

The local launcher is designed for the PC it runs on. Do not forward port 8001 through your router or expose it to the internet.

## If something goes wrong

- **PHP not found:** check that the file is exactly `athenaeum\php\php.exe`.
- **Missing DLL or extension error:** confirm you downloaded x64 PHP, installed the matching Microsoft runtime, and enabled the four extensions in `php.ini`. Verify the `extension_dir` is correct.
- **Browser cannot connect:** check that the Command Prompt window is still open. If port 8001 is in use, open Command Prompt in the Athenaeum folder and run `start-server.bat 8002`. Then visit [http://127.0.0.1:8002](http://127.0.0.1:8002).
- **Cannot save changes:** make sure the app folder is writable, rather than under Program Files, inside a ZIP, or on a restricted network drive.

[Return to the project page](../README.md)
