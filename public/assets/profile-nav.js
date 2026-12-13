(() => {
  const labels={
  "fa": [
    "خانه",
    "راهنماها",
    "جستجو",
    "ابزارها",
    "حساب من"
  ],
  "en": [
    "Home",
    "Guides",
    "Search",
    "Tools",
    "Account"
  ],
  "tr": [
    "Ana sayfa",
    "Rehberler",
    "Ara",
    "Araçlar",
    "Hesabım"
  ],
  "ar": [
    "الرئيسية",
    "الأدلة",
    "بحث",
    "الأدوات",
    "حسابي"
  ],
  "ru": [
    "Главная",
    "Гиды",
    "Поиск",
    "Сервисы",
    "Профиль"
  ]
};
  const lang=document.documentElement.lang;
  const nav=document.getElementById('profile-nav');
  nav.setAttribute('aria-label',({fa:'ناوبری',en:'Navigation',ar:'التنقل',ru:'Навигация',tr:'Gezinme'})[lang]);
  nav.querySelectorAll('a').forEach((link,i)=>{
    link.querySelector('span').textContent=labels[lang][i];
    if(!link.hasAttribute('aria-current')){
      const url=new URL(link.href);
      url.searchParams.set('lang',lang);
      link.href=url.href;
    }
  });
  document.querySelector('.ua-account-brand').href=nav.querySelector('a').href;
  const media=matchMedia('(prefers-color-scheme: dark)');
  function theme(){
    let mode;
    try{mode=localStorage.getItem('ua-theme')}catch{}
    document.documentElement.dataset.theme=mode==='dark'||(mode!=='light'&&media.matches)?'dark':'light';
  }
  theme();
  media.addEventListener?.('change',theme);
  window.addEventListener('pageshow',theme);
})();
