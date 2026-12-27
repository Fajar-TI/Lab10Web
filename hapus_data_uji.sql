-- Praktikum 13: menghapus seluruh data uji (judul berawalan [UJI]).
USE latihan_oop;
DELETE FROM artikel WHERE judul LIKE '[UJI]%';
