<?php

return [

    'types' => [
        ['code' => 'N', 'label' => '(N) Citizen'],
        ['code' => 'E', 'label' => '(E) Associate'],
        ['code' => 'P', 'label' => '(P) Naturalized'],
        ['code' => 'A', 'label' => '(A) Temporary'],
        ['code' => 'F', 'label' => '(F) Foreigner'],
        ['code' => 'TH', 'label' => '(TH) Monk / Nun'],
        ['code' => 'G', 'label' => '(G) Guest'],
    ],

    'regions' => [
        '1' => [
            'name' => '1 - Kachin State',
            'townships' => ['AhGaYa', 'BaMaNa', 'HaPaNa', 'KaMaNa', 'KaMaTa', 'KhaPhaNa', 'LaGaNa', 'MaKaNa', 'MaKhaBa', 'MaMaNa', 'MaNyaNa', 'MaSaNa', 'MaTaNa', 'NaMaNa', 'PaTaAh', 'PhaKaNa', 'SaBaNa', 'SaDaNa', 'SaLaNa', 'TaNaNa', 'WaMaNa', 'YaBaYa', 'YaKaNa'],
        ],
        '2' => [
            'name' => '2 - Kayah State',
            'townships' => ['BaLaKha', 'DaMaSa', 'LaKaNa', 'MaSaNa', 'PhaSaNa', 'PhaYaSa', 'YaTaNa', 'YaThaNa'],
        ],
        '3' => [
            'name' => '3 - Kayin State',
            'townships' => ['BaAhNa', 'BaGaLa', 'KaDaNa', 'KaKaYa', 'KaMaMa', 'KaSaKa', 'LaBaNa', 'MaWaTa', 'PhaAhNa', 'PhaPaNa', 'SaKaLa', 'ThaTaNa', 'WaLaMa', 'YaYaTha'],
        ],
        '4' => [
            'name' => '4 - Chin State',
            'townships' => ['HaKhaNa', 'HaTaLa', 'KaPaLa', 'MaTaNa', 'MaTaPa', 'PaLaWa', 'PhaLaNa', 'TaTaNa', 'TaZaNa', 'YaKhaDa', 'YaZaNa'],
        ],
        '5' => [
            'name' => '5 - Sagaing Region',
            'townships' => ['AhTaNa', 'AhYaTa', 'BaMaNa', 'BaTaLa', 'DaHaNa', 'HaMaLa', 'KaBaLa', 'KaLaHta', 'KaLaNa', 'KaLaTa', 'KaLaWa', 'KaMaNa', 'KaNaNa', 'KaThaNa', 'KhaOuNa', 'KhaTaNa', 'LaHaNa', 'LaYaNa', 'MaKaNa', 'MaLaNa', 'MaMaNa', 'MaYaNa', 'NaYaNa', 'NgaZaNa', 'PaLaBa', 'PaLaNa', 'PhaPaNa', 'SaKaNa', 'SaLaKa', 'TaMaNa', 'TaSaNa', 'WaLaNa', 'WaThaNa', 'YaBaNa', 'YaMaPa', 'YaOuNa'],
        ],
        '6' => [
            'name' => '6 - Tanintharyi Region',
            'townships' => ['BaPaNa', 'HtaWaNa', 'KaLaAh', 'KaSaNa', 'KaThaNa', 'KaYaYa', 'KhaMaKa', 'LaLaNa', 'MaAhYa', 'MaMaNa', 'MaTaNa', 'PaLaNa', 'PaLaTa', 'TaNaTha', 'ThaYaKha', 'YaPhaNa'],
        ],
        '7' => [
            'name' => '7 - Bago Region',
            'townships' => ['AhPhaNa', 'AhTaNa', 'DaOuNa', 'HtaTaPa', 'KaKaNa', 'KaPaKa', 'KaTaKha', 'KaWaNa', 'LaPaTa', 'MaLaNa', 'MaNyaNa', 'NaTaLa', 'NyaLaPa', 'OuKhaNa', 'OuTaNa', 'PaKhaNa', 'PaMaNa', 'PaNaKa', 'PaTaNa', 'PaTaTa', 'PhaMaNa', 'TaNgaNa', 'ThaKaNa', 'ThaNaPa', 'ThaWaTa', 'WaMaNa', 'YaKaNa', 'YaTaNa', 'YaTaYa', 'ZaKaNa'],
        ],
        '8' => [
            'name' => '8 - Magway Region',
            'townships' => ['AhLaNa', 'ChaKaNa', 'GaGaNa', 'HtaLaNa', 'KaHtaNa', 'KaMaNa', 'KhaMaNa', 'MaBaNa', 'MaHtaNa', 'MaKaNa', 'MaLaNa', 'MaMaNa', 'MaTaNa', 'MaThaNa', 'NaMaNa', 'NgaPhaNa', 'PaKhaKa', 'PaMaNa', 'PaPhaNa', 'SaLaNa', 'SaMaNa', 'SaPhaNa', 'SaTaYa', 'TaTaKa', 'ThaYaNa', 'YaNaKha', 'YaSaKa'],
        ],
        '9' => [
            'name' => '9 - Mandalay Region',
            'townships' => ['AhMaYa', 'AhMaZa', 'ChaAhTha', 'ChaMaTha', 'DaKhaTha', 'KaPaTa', 'KaSaNa', 'KhaAhZa', 'KhaMaSa', 'LaWaNa', 'MaHaMa', 'MaHtaLa', 'MaKaNa', 'MaKhaNa', 'MaLaNa', 'MaMaNa', 'MaTaYa', 'MaThaNa', 'MaYaMa', 'MaYaTa', 'NaHtaKa', 'NgaZaNa', 'NyaOuNa', 'OuTaTha', 'PaBaNa', 'PaBaTha', 'PaKaKha', 'PaMaNa', 'PaOuLa', 'PaThaKa', 'PhaYaNa', 'SaKaNa', 'SaKaTa', 'TaKaNa', 'TaKaTa', 'TaTaOu', 'TaThaNa', 'ThaPaKa', 'ThaSaNa', 'WaTaNa', 'YaMaTha', 'ZaBaTha', 'ZaYaTha'],
        ],
        '10' => [
            'name' => '10 - Mon State',
            'townships' => ['BaLaNa', 'KaHtaNa', 'KaMaYa', 'KhaSaNa', 'KhaZaNa', 'LaMaNa', 'MaDaNa', 'MaLaMa', 'PaMaNa', 'ThaHtaNa', 'ThaPhaYa', 'YaMaNa'],
        ],
        '11' => [
            'name' => '11 - Rakhine State',
            'townships' => ['AhMaNa', 'BaSaTa', 'BaThaTa', 'GaMaNa', 'KaPhaNa', 'KaTaNa', 'KaTaLa', 'MaAhNa', 'MaAhTa', 'MaOuNa', 'MaPaNa', 'MaTaNa', 'PaNaKa', 'PaNaTa', 'PaTaNa', 'YaBaNa', 'YaThaTa', 'SaTaNa', 'TaKaNa', 'TaPaWa', 'ThaTaNa'],
        ],
        '12' => [
            'name' => '12 - Yangon Region',
            'townships' => ['AhLaNa', 'AhSaNa', 'BaHaNa', 'BaTaHta', 'DaGaMa', 'DaGaNa', 'DaGaSa', 'DaGaTa', 'DaGaYa', 'DaLaNa', 'DaPaNa', 'HtaTaPa', 'KaKaKa', 'KaKhaKa', 'KaMaNa', 'KaMaYa', 'KaMaTa', 'KaTaNa', 'KaTaTa', 'KhaYaNa', 'LaKaNa', 'LaMaNa', 'LaMaTa', 'LaThaNa', 'LaThaYa', 'MaBaNa', 'MaGaDa', 'MaGaTa', 'MaYaKa', 'OuKaMa', 'OuKaNa', 'OuKaTa', 'PaBaTa', 'PaZaTa', 'SaKhaNa', 'SaKaKha', 'SaKaNa', 'TaKaNa', 'TaMaNa', 'TaTaHta', 'TaTaNa', 'ThaGaKa', 'ThaKaTa', 'ThaKhaNa', 'ThaLaNa', 'YaKaNa', 'YaPaTha'],
        ],
        '13' => [
            'name' => '13 - Shan State',
            'townships' => ['AhKhaNa', 'AhTaNa', 'HaHaNa', 'HaPaNa', 'HaTaNa', 'KaHaNa', 'KaKaNa', 'KaKhaNa', 'KaLaDa', 'KaLaHta', 'KaLaNa', 'KaLaTa', 'KaMaNa', 'KaTaLa', 'KaTaNa', 'KaTaTa', 'KaThaNa', 'KhaLaNa', 'KhaYaHa', 'LaKaNa', 'LaKhaNa', 'LaKhaTa', 'LaLaNa', 'LaYaNa', 'MaBaNa', 'MaHaYa', 'MaHtaNa', 'MaHtaTa', 'MaKaHta', 'MaKaNa', 'MaKhaNa', 'MaLaNa', 'MaMaHta', 'MaMaNa', 'MaMaTa', 'MaNaNa', 'MaNgaNa', 'MaPaHta', 'MaPaNa', 'MaPhaHta', 'MaPhaNa', 'MaSaNa', 'MaSaTa', 'MaTaNa', 'MaTaTa', 'MaYaHta', 'MaYaNa', 'MaYaTa', 'NaHtaNa', 'NaKaNa', 'NaKhaNa', 'NaKhaTa', 'NaMaTa', 'NaPhaNa', 'NaSaNa', 'NaTaNa', 'NaTaYa', 'NyaYaNa', 'PaLaNa', 'PaLaTa', 'PaPaKa', 'PaSaNa', 'PaTaYa', 'PaWaNa', 'PhaKhaNa', 'SaHpaNa', 'SaSaNa', 'TaKaNa', 'TaKhaLa', 'TaLaNa', 'TaMaNya', 'TaYaNa', 'ThaNaNa', 'ThaPaNa', 'YaNgaNa', 'YaSaNa'],
        ],
        '14' => [
            'name' => '14 - Ayeyarwady Region',
            'townships' => ['AhGaPa', 'AhMaNa', 'AhMaTa', 'BaKaLa', 'DaDaYa', 'DaNaPha', 'HaKaKa', 'HaThaTa', 'KaKaHta', 'KaKaNa', 'KaKhaNa', 'KaLaNa', 'KaPaNa', 'LaMaNa', 'LaPaTa', 'MaAhBa', 'MaAhNa', 'MaMaKa', 'MaMaNa', 'NgaPaTa', 'NgaSaNa', 'NgaThaKha', 'NgaYaKa', 'NyaTaNa', 'PaSaLa', 'PaTaNa', 'PaThaNa', 'PhaPaNa', 'ThaPaNa', 'WaKhaMa', 'YaKaNa', 'ZaLaNa'],
        ],
    ],

];
