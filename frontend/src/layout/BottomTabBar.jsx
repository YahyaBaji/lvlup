import { useTranslation } from 'react-i18next';
import { Link, useLocation } from 'react-router-dom';
import { Gamepad2, Users, MessageCircle, Settings as SettingsIcon, UserPlus } from 'lucide-react';

export function BottomTabBar() {
  const { t } = useTranslation();
  const location = useLocation();

  const tabs = [
    { path: '/', label: t('tabs.home'), icon: Gamepad2, match: (p) => p === '/' },
    { path: '/games', label: t('tabs.games'), icon: Users, match: (p) => p === '/games' },
    {
      path: '/matches',
      label: t('tabs.matches'),
      icon: MessageCircle,
      match: (p) => p === '/matches' || p.startsWith('/chat'),
    },
    { path: '/requests', label: t('nav.requests'), icon: UserPlus, match: (p) => p === '/requests' },
    { path: '/settings', label: t('tabs.settings'), icon: SettingsIcon, match: (p) => p === '/settings' },
  ];

  return (
    <nav className="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-gray-900/95 backdrop-blur border-t border-gray-700 z-40">
      <div className="flex items-center justify-around h-full">
        {tabs.map((tab) => {
          const isActive = tab.match(location.pathname);
          const Icon = tab.icon;
          return (
            <Link
              key={tab.path}
              to={tab.path}
              className={`flex flex-col items-center justify-center h-full w-full px-1 text-[11px] sm:text-xs transition-colors min-w-0 ${
                isActive ? 'text-purple-400' : 'text-gray-400 hover:text-purple-400'
              }`}
              aria-current={isActive ? 'page' : undefined}
            >
              <Icon className="w-5 h-5 mb-1 shrink-0" />
              <span className={`max-w-full truncate ${isActive ? 'font-medium' : 'font-normal'}`}>{tab.label}</span>
            </Link>
          );
        })}
      </div>
    </nav>
  );
}
