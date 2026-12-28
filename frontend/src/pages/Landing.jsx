import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Gamepad2, Shield, Sparkles, Clock, ArrowRight, Menu, X } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { getGameLogoBySlug } from '../utils/games';

const features = [
  {
    icon: Gamepad2,
    title: 'Find Compatible Teammates',
    description: 'Match with players who share your games, language, skill level, and play time.',
  },
  {
    icon: Shield,
    title: 'Safe by Design',
    description: 'No contact details shared until you mutually opt in. Age-pool separation keeps minors safe.',
  },
  {
    icon: Sparkles,
    title: 'Playstyle Matching',
    description: 'A short temperament quiz helps pair you with players who match your vibe.',
  },
  {
    icon: Clock,
    title: 'Looking Now',
    description: "Signal you're ready to play and see who else is online right now.",
  },
];

const games = [
  { name: 'Valorant', slug: 'valorant', players: '12M+' },
  { name: 'Fortnite', slug: 'fortnite', players: '8M+' },
  { name: 'PUBG', slug: 'pubg', players: '6M+' },
  { name: 'Minecraft', slug: 'minecraft', players: '10M+' },
  { name: 'FiveM', slug: 'fivem', players: '4M+' },
];

export default function Landing() {
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const { user } = useAuth();
  const isAuthenticated = !!user;

  return (
    <div className="min-h-screen bg-gray-900 text-white">
      {/* Top nav */}
      <nav className="fixed top-0 left-0 right-0 bg-gray-900/80 backdrop-blur border-b border-gray-700 z-30 px-4">
        <div className="flex items-center justify-between h-16">
          <Link to="/" className="flex items-center shrink-0" aria-label="LvlUp home">
            <img src="/logo.png" alt="LvlUp" className="h-14 w-auto object-contain sm:h-16" />
          </Link>
          <div className="hidden md:flex items-center gap-6">
            <Link to="/" className="text-sm font-medium text-gray-300 hover:text-white">Home</Link>
            {isAuthenticated ? (
              <>
                <Link to="/games" className="text-sm font-medium text-gray-300 hover:text-white">Games</Link>
                <Link to="/matches" className="text-sm font-medium text-gray-300 hover:text-white">Matches</Link>
                <Link to="/" className="bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">Go to App</Link>
              </>
            ) : (
              <>
                <Link to="/login" className="bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">Sign In</Link>
                <Link to="/signup" className="bg-white hover:bg-gray-100 text-gray-900 px-4 py-2 rounded-lg text-sm font-medium transition-colors">Get Started</Link>
              </>
            )}
          </div>
          <button
            onClick={() => setIsMenuOpen(!isMenuOpen)}
            className="md:hidden p-2 text-gray-300 hover:text-white"
            aria-label={isMenuOpen ? 'Close menu' : 'Open menu'}
            aria-expanded={isMenuOpen}
          >
            {isMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>

        {/* Mobile menu */}
        {isMenuOpen && (
          <div className="md:hidden border-t border-gray-700 py-4 space-y-2 bg-gray-900">
            <Link to="/" onClick={() => setIsMenuOpen(false)} className="block px-2 py-2 text-sm text-gray-300 hover:text-white">
              Home
            </Link>
            {isAuthenticated ? (
              <>
                <Link to="/games" onClick={() => setIsMenuOpen(false)} className="block px-2 py-2 text-sm text-gray-300 hover:text-white">
                  Games
                </Link>
                <Link to="/matches" onClick={() => setIsMenuOpen(false)} className="block px-2 py-2 text-sm text-gray-300 hover:text-white">
                  Matches
                </Link>
                <Link
                  to="/"
                  onClick={() => setIsMenuOpen(false)}
                  className="block text-center bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-lg text-sm font-medium"
                >
                  Go to App
                </Link>
              </>
            ) : (
              <>
                <Link
                  to="/login"
                  onClick={() => setIsMenuOpen(false)}
                  className="block text-center bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-lg text-sm font-medium"
                >
                  Sign In
                </Link>
                <Link
                  to="/signup"
                  onClick={() => setIsMenuOpen(false)}
                  className="block text-center bg-white hover:bg-gray-100 text-gray-900 px-4 py-2 rounded-lg text-sm font-medium"
                >
                  Get Started
                </Link>
              </>
            )}
          </div>
        )}
      </nav>

      {/* Hero */}
      <section className="pt-24 pb-14 sm:pt-32 sm:pb-20 px-4">
        <div className="max-w-7xl mx-auto text-center">
          <h1 className="font-heading text-4xl sm:text-5xl md:text-7xl font-bold text-white mb-6 tracking-tight">
            Find your perfect{' '}
            <span className="text-purple-500">teammate</span>
          </h1>
          <p className="text-lg md:text-xl text-gray-300 mb-10 max-w-2xl mx-auto leading-relaxed">
            Match with gamers who share your favorite games, language, skill level, and availability.
            Safe, age-appropriate, and built for real connections.
          </p>
          <div className="flex flex-col sm:flex-row gap-4 justify-center">
            <Link to="/signup" className="flex items-center justify-center gap-2 bg-purple-600 hover:bg-purple-500 text-white px-8 py-4 rounded-xl text-lg font-medium transition-colors">
              Get Started <ArrowRight className="w-4 h-4" />
            </Link>
            <a href="#games" className="flex items-center justify-center gap-2 bg-gray-800 hover:bg-gray-700 text-white px-8 py-4 rounded-xl text-lg font-medium transition-colors">
              Explore Games
            </a>
          </div>
        </div>
      </section>

      {/* Features */}
      <section className="py-12 sm:py-20 px-4 bg-gray-850">
        <div className="max-w-7xl mx-auto">
          <div className="grid md:grid-cols-2 gap-4 sm:gap-8">
            {features.map((feature) => (
              <div key={feature.title} className="bg-gray-900/50 border border-gray-700 rounded-xl p-5 sm:p-6 hover:border-purple-500/50 transition-colors">
                <div className="w-10 h-10 bg-purple-600/20 rounded-lg flex items-center justify-center mb-4">
                  <feature.icon className="w-5 h-5 text-purple-400" />
                </div>
                <h3 className="text-lg font-semibold text-white mb-3">{feature.title}</h3>
                <p className="text-gray-400 text-sm leading-relaxed">{feature.description}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Games */}
      <section id="games" className="py-12 sm:py-20 px-4">
        <div className="max-w-7xl mx-auto">
          <div className="text-center mb-8 sm:mb-12">
            <h2 className="font-heading text-2xl sm:text-3xl font-bold text-white mb-4">Supported Games</h2>
            <p className="text-gray-400">Five launch titles at MVP</p>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
            {games.map((game) => {
              const logo = getGameLogoBySlug(game.slug);
              return (
                <div key={game.name} className="bg-gray-800 border border-gray-700 rounded-xl p-5 text-center hover:border-purple-500/50 transition-colors">
                  <div className="h-20 bg-gray-900 rounded-lg flex items-center justify-center px-4 py-3 mb-4 border border-gray-700/70">
                    {logo ? (
                      <img src={logo} alt={game.name} className="max-h-full max-w-full object-contain" />
                    ) : (
                      <Gamepad2 className="w-8 h-8 text-gray-400" />
                    )}
                  </div>
                  <h4 className="font-medium text-white">{game.name}</h4>
                  <p className="text-xs text-gray-500">{game.players} players</p>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* Footer */}
      <footer className="border-t border-gray-800 py-10 px-4">
        <div className="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-4">
          <div className="flex items-center">
            <img src="/logo.png" alt="LvlUp" className="h-12 w-auto object-contain" />
          </div>
          <div className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-gray-400">
            <Link to="/terms" className="hover:text-white">Terms</Link>
            <Link to="/privacy" className="hover:text-white">Privacy</Link>
            <Link to="/safety" className="hover:text-white">Safety Rules</Link>
          </div>
        </div>
      </footer>
    </div>
  );
}
