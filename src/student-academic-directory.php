<?php
declare(strict_types=1);
// Projection of the existing public UA_UNIVERSITIES directory; not an enrollment claim.
function ua_student_academic_directory():array{
    return json_decode(<<<'JSON'
[
  {
    "id": "bogazici",
    "name": "Boğaziçi Üniversitesi"
  },
  {
    "id": "galatasaray",
    "name": "Galatasaray Üniversitesi"
  },
  {
    "id": "istanbul-medeniyet",
    "name": "İstanbul Medeniyet Üniversitesi"
  },
  {
    "id": "itu",
    "name": "İstanbul Teknik Üniversitesi"
  },
  {
    "id": "istanbul",
    "name": "İstanbul Üniversitesi"
  },
  {
    "id": "cerrahpasa",
    "name": "İstanbul Üniversitesi-Cerrahpaşa"
  },
  {
    "id": "marmara",
    "name": "Marmara Üniversitesi"
  },
  {
    "id": "msgsu",
    "name": "Mimar Sinan Güzel Sanatlar Üniversitesi"
  },
  {
    "id": "sbu",
    "name": "Sağlık Bilimleri Üniversitesi"
  },
  {
    "id": "tau",
    "name": "Türk-Alman Üniversitesi"
  },
  {
    "id": "ytu",
    "name": "Yıldız Teknik Üniversitesi"
  },
  {
    "id": "acibadem",
    "name": "Acıbadem Mehmet Ali Aydınlar Üniversitesi"
  },
  {
    "id": "altinbas",
    "name": "Altınbaş Üniversitesi"
  },
  {
    "id": "bahcesehir",
    "name": "Bahçeşehir Üniversitesi"
  },
  {
    "id": "beykent",
    "name": "İstanbul Beykent Üniversitesi"
  },
  {
    "id": "beykoz",
    "name": "Beykoz Üniversitesi"
  },
  {
    "id": "bezmialem",
    "name": "Bezmialem Vakıf Üniversitesi"
  },
  {
    "id": "biruni",
    "name": "Biruni Üniversitesi"
  },
  {
    "id": "demiroglu",
    "name": "Demiroğlu Bilim Üniversitesi"
  },
  {
    "id": "dogus",
    "name": "Doğuş Üniversitesi"
  },
  {
    "id": "fsm",
    "name": "Fatih Sultan Mehmet Vakıf Üniversitesi"
  },
  {
    "id": "fenerbahce",
    "name": "Fenerbahçe Üniversitesi"
  },
  {
    "id": "halic",
    "name": "Haliç Üniversitesi"
  },
  {
    "id": "isik",
    "name": "Işık Üniversitesi"
  },
  {
    "id": "ibn-haldun",
    "name": "İbn Haldun Üniversitesi"
  },
  {
    "id": "29-mayis",
    "name": "İstanbul 29 Mayıs Üniversitesi"
  },
  {
    "id": "arel",
    "name": "İstanbul Arel Üniversitesi"
  },
  {
    "id": "atlas",
    "name": "İstanbul Atlas Üniversitesi"
  },
  {
    "id": "aydin",
    "name": "İstanbul Aydın Üniversitesi"
  },
  {
    "id": "bilgi",
    "name": "İstanbul Bilgi Üniversitesi"
  },
  {
    "id": "esenyurt",
    "name": "İstanbul Esenyurt Üniversitesi"
  },
  {
    "id": "galata",
    "name": "İstanbul Galata Üniversitesi"
  },
  {
    "id": "gedik",
    "name": "İstanbul Gedik Üniversitesi"
  },
  {
    "id": "gelisim",
    "name": "İstanbul Gelişim Üniversitesi"
  },
  {
    "id": "kent",
    "name": "İstanbul Kent Üniversitesi"
  },
  {
    "id": "kultur",
    "name": "İstanbul Kültür Üniversitesi"
  },
  {
    "id": "medipol",
    "name": "İstanbul Medipol Üniversitesi"
  },
  {
    "id": "nisantasi",
    "name": "İstanbul Nişantaşı Üniversitesi"
  },
  {
    "id": "okan",
    "name": "İstanbul Okan Üniversitesi"
  },
  {
    "id": "rumeli",
    "name": "İstanbul Rumeli Üniversitesi"
  },
  {
    "id": "izu",
    "name": "İstanbul Sabahattin Zaim Üniversitesi"
  },
  {
    "id": "istun",
    "name": "İstanbul Sağlık ve Teknoloji Üniversitesi"
  },
  {
    "id": "ticaret",
    "name": "İstanbul Ticaret Üniversitesi"
  },
  {
    "id": "topkapi",
    "name": "İstanbul Topkapı Üniversitesi"
  },
  {
    "id": "yeni-yuzyil",
    "name": "İstanbul Yeni Yüzyıl Üniversitesi"
  },
  {
    "id": "istinye",
    "name": "İstinye Üniversitesi"
  },
  {
    "id": "kadir-has",
    "name": "Kadir Has Üniversitesi"
  },
  {
    "id": "koc",
    "name": "Koç Üniversitesi"
  },
  {
    "id": "maltepe",
    "name": "Maltepe Üniversitesi"
  },
  {
    "id": "mef",
    "name": "MEF Üniversitesi"
  },
  {
    "id": "ozyegin",
    "name": "Özyeğin Üniversitesi"
  },
  {
    "id": "piri-reis",
    "name": "Piri Reis Üniversitesi"
  },
  {
    "id": "sabanci",
    "name": "Sabancı Üniversitesi"
  },
  {
    "id": "uskudar",
    "name": "Üsküdar Üniversitesi"
  },
  {
    "id": "yeditepe",
    "name": "Yeditepe Üniversitesi"
  },
  {
    "id": "adiguzel",
    "name": "Ataşehir Adıgüzel Meslek Yüksekokulu"
  },
  {
    "id": "issb",
    "name": "İstanbul Sağlık ve Sosyal Bilimler Meslek Yüksekokulu"
  },
  {
    "id": "sisli",
    "name": "İstanbul Şişli Meslek Yüksekokulu"
  },
  {
    "id": "tibu",
    "name": "Türkiye Uluslararası İslam, Bilim ve Teknoloji Üniversitesi"
  },
  {
    "id": "tju",
    "name": "Türk-Japon Bilim ve Teknoloji Üniversitesi"
  },
  {
    "id": "msu",
    "name": "Milli Savunma Üniversitesi"
  }
]
JSON, true, 8, JSON_THROW_ON_ERROR);
}
