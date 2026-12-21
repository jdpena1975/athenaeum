@echo off
echo Starting Museum Booking Development Server...
echo Visit http://localhost:8000 in your browser.
echo Press Ctrl+C to stop the server.
.\php\php.exe -S localhost:8000 -t public
pause
