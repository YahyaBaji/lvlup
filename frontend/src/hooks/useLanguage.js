import { useEffect, useCallback } from 'react';
import { useTranslation } from 'react-i18next';

export function useLanguage() {
  const { i18n } = useTranslation();

  useEffect(() => {
    const lang = i18n.language || 'en';
    const isRTL = lang === 'ar';
    document.documentElement.lang = lang;
    document.documentElement.dir = isRTL ? 'rtl' : 'ltr';
    document.dir = isRTL ? 'rtl' : 'ltr';
    localStorage.setItem('lvlup_dir', isRTL ? 'rtl' : 'ltr');
    localStorage.setItem('lvlup_lang', lang);
  }, [i18n.language]);

  const changeLanguage = useCallback((lang) => {
    if (['en', 'fr', 'ar'].includes(lang)) {
      i18n.changeLanguage(lang);
      localStorage.setItem('lvlup_lang', lang);
    }
  }, [i18n]);

  return { changeLanguage, currentLanguage: i18n.language, isRTL: i18n.language === 'ar' };
}
