sklep-demo v1.6;
Punktem startowym strony jest index.php
Źródłem zdjęć jest strona https://www.x-kom.pl

strona testowana przy użyciu serwera Apache, i MySQL w XAMPP
po umieszczeniu plików strony w C:\xampp\htdocs\lab6 i włączeniu serwera Apache i MySQL panel CMS jest dostępny pod linkiem http://localhost/lab7/admin/admin.php

Po zaimportowaniu struktury bazy ze schema.sql zaimportować wartości z seed.sql, poczym utworzyć użytkownika user_lab z uprawnieniem SELECT na localhost z dostępem do page_list i wpisać ustawione przez siebie hasło w cfg.example.php, strona zacznie w pełni działać po zmianie nazwy cfg.example.php na cfg.php, podobnie zrobić z plikiem cfg_admin.example.php, po wypełnieniu zmienić nazwe na cfg_admin.php

composer został zainstalowany przez wykonanie komendy 'composer require ezyang/htmlpurifier' w katalogu C:\xampp\htdocs\lab7