<?php
echo "Admin (admin123):<br>";
echo password_hash('admin123', PASSWORD_DEFAULT);

echo "<br><br>Penghuni (123456):<br>";
echo password_hash('123456', PASSWORD_DEFAULT);