import { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, ArrowRight, Gamepad2, Globe, Clock, MessageCircle, User, Gamepad2 as GamepadIcon } from 'lucide-react';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { Chip } from '../components/Chip';
import { onboarding, games as gamesApi } from '../api/endpoints';
import { useAuth } from '../contexts/AuthContext';
import { useLanguage } from '../hooks/useLanguage';
import { AVATARS, DEFAULT_AVATAR } from '../utils/avatars';
import { getGameLogo, getGameIcon } from '../utils/games';

const STEPS = [
  { id: 1, title: 'languages', icon: Globe, description: 'step1_desc' },
  { id: 2, title: 'games', icon: Gamepad2, description: 'step2_desc' },
  { id: 3, title: 'skill', icon: GamepadIcon, description: 'step3_desc' },
  { id: 4, title: 'availability', icon: Clock, description: 'step4_desc' },
  { id: 5, title: 'quiz', icon: MessageCircle, description: 'step5_desc' },
  { id: 6, title: 'avatar', icon: User, description: 'step6_desc' },
];

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const TIME_SLOTS = ['morning', 'afternoon', 'evening', 'night'];

export default function Onboarding() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { setUser, checkAuth } = useAuth();
  const { currentLanguage } = useLanguage();
  const [currentStep, setCurrentStep] = useState(1);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [gamesList, setGamesList] = useState([]);
  const [quizQuestions, setQuizQuestions] = useState([]);
  const [quizLoading, setQuizLoading] = useState(false);
  const [formData, setFormData] = useState({
    languages: [],
    games: [],
    availability: [],
    quizAnswers: {},
    username: '',
    avatar_type: DEFAULT_AVATAR,
  });

  useEffect(() => {
    const bootstrap = async () => {
      try {
        const [statusResponse, gamesResponse] = await Promise.all([
          onboarding.status(),
          gamesApi.list(),
        ]);
        setGamesList(gamesResponse.data.games || []);
        if (statusResponse.data.onboarding_completed) {
          setUser((prev) => ({ ...(prev || {}), onboarding_completed: true }));
          navigate('/');
        }
      } catch (e) {
        // Not authenticated or error — continue
      }
    };
    bootstrap();
  }, [navigate, setUser]);

  // Load quiz questions when reaching step 5
  useEffect(() => {
    if (currentStep !== 5 || quizQuestions.length > 0) return;
    let cancelled = false;
    const loadQuiz = async () => {
      setQuizLoading(true);
      try {
        const lang = ['en', 'fr', 'ar'].includes(currentLanguage) ? currentLanguage : 'en';
        const res = await onboarding.quizQuestions(lang);
        if (!cancelled) setQuizQuestions(res.data.questions || []);
      } catch (e) {
        if (!cancelled) setError(t('onboarding.quizLoadFailed', 'Failed to load quiz questions'));
      } finally {
        if (!cancelled) setQuizLoading(false);
      }
    };
    loadQuiz();
    return () => { cancelled = true; };
  }, [currentStep, currentLanguage, quizQuestions.length, t]);

  const step = STEPS.find((s) => s.id === currentStep);

  const buildStepData = () => {
    switch (currentStep) {
      case 1:
        return { languages: formData.languages };
      case 2:
      case 3:
        return {
          games: formData.games.map((g) => ({
            game_id: g.game_id,
            skill_tier: g.skill_tier ?? null,
          })),
        };
      case 4:
        return { availability: formData.availability };
      case 5:
        return { answers: formData.quizAnswers };
      case 6:
        return { username: formData.username.trim(), avatar_type: formData.avatar_type };
      default:
        return {};
    }
  };

  const handleSave = async () => {
    setError('');
    setLoading(true);
    try {
      await onboarding.saveStep(currentStep, buildStepData());
      if (currentStep < STEPS.length) {
        setCurrentStep(currentStep + 1);
      } else {
        // Refresh full user object (do NOT replace user with the minimal status response)
        await checkAuth();
        navigate('/');
      }
    } catch (err) {
      setError(err.response?.data?.error || 'Failed to save step');
    } finally {
      setLoading(false);
    }
  };

  const handleLanguageToggle = (code) => {
    setFormData({
      ...formData,
      languages: formData.languages.includes(code)
        ? formData.languages.filter((c) => c !== code)
        : [...formData.languages, code],
    });
  };

  const handleGameSelect = (gameId) => {
    const exists = formData.games.some((g) => g.game_id === gameId);
    setFormData({
      ...formData,
      games: exists
        ? formData.games.filter((g) => g.game_id !== gameId)
        : [...formData.games, { game_id: gameId, skill_tier: null }],
    });
  };

  const handleSkillTier = (gameId, tier) => {
    setFormData({
      ...formData,
      games: formData.games.map((g) =>
        g.game_id === gameId ? { ...g, skill_tier: tier } : g
      ),
    });
  };

  const handleAvailabilityToggle = (day, timeSlot) => {
    const exists = formData.availability.some(
      (s) => s.day_of_week === day && s.time_slot === timeSlot
    );
    setFormData({
      ...formData,
      availability: exists
        ? formData.availability.filter(
            (s) => !(s.day_of_week === day && s.time_slot === timeSlot)
          )
        : [...formData.availability, { day_of_week: day, time_slot: timeSlot }],
    });
  };

  const handleQuizAnswer = (questionId, optionId) => {
    setFormData({
      ...formData,
      quizAnswers: { ...formData.quizAnswers, [questionId]: optionId },
    });
  };

  const canProceed = () => {
    switch (currentStep) {
      case 1: return formData.languages.length > 0;
      case 2: return formData.games.length > 0;
      case 3: return formData.games.length > 0 && formData.games.every((g) => g.skill_tier !== null);
      case 4: return true; // Optional
      case 5: return quizQuestions.length > 0 && quizQuestions.every((q) => formData.quizAnswers[q.id] !== undefined);
      case 6: return formData.username.trim().length >= 3;
      default: return false;
    }
  };

  const progress = (currentStep / STEPS.length) * 100;

  return (
    <div className="min-h-screen bg-gray-900 flex flex-col">
      <nav className="border-b border-gray-800 px-4 sm:px-6 py-3 sm:py-4">
        <button type="button" onClick={() => navigate('/')} className="flex items-center" aria-label="LvlUp home">
          <img src="/logo.png" alt="LvlUp" className="h-12 w-auto object-contain sm:h-14" />
        </button>
      </nav>

      <div className="flex-1 flex items-center justify-center px-4 py-6 sm:py-8">
        <div className="w-full max-w-2xl">
          {/* Progress */}
          <div className="mb-8">
            <div className="flex justify-between text-sm mb-2">
              <span className="text-gray-400">{t('onboarding.step', { current: currentStep, total: STEPS.length })}</span>
              <span className="text-purple-400 font-medium">{Math.round(progress)}%</span>
            </div>
            <div className="w-full bg-gray-800 rounded-full h-2">
              <div
                className="bg-purple-600 h-2 rounded-full transition-all duration-300"
                style={{ width: `${progress}%` }}
              />
            </div>
          </div>

          <Card className="p-4 sm:p-8">
            <div className="text-center mb-8">
              <h2 className="text-2xl font-bold text-white mb-2">{t(`onboarding.steps.${step.title}`)}</h2>
              <p className="text-gray-400">{t(`onboarding.${step.description}`)}</p>
            </div>

            {error && (
              <div className="mb-6 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
                {error}
              </div>
            )}

            {/* Step 1: Languages */}
            {currentStep === 1 && (
              <div className="space-y-4">
                <p className="text-gray-300 text-sm mb-4">{t('onboarding.step1_instruction')}</p>
                <div className="flex flex-wrap gap-3">
                  {['en', 'fr', 'ar', 'dy'].map((lang) => (
                    <Chip
                      key={lang}
                      variant={formData.languages.includes(lang) ? 'primary' : 'default'}
                      onClick={() => handleLanguageToggle(lang)}
                    >
                      {lang.toUpperCase()}
                    </Chip>
                  ))}
                </div>
              </div>
            )}

            {/* Step 2: Games */}
            {currentStep === 2 && (
              <div className="space-y-4">
                <p className="text-gray-300 text-sm mb-4">{t('onboarding.step2_instruction')}</p>
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                  {gamesList.map((game) => {
                    const selected = formData.games.some((g) => g.game_id === game.id);
                    const logo = getGameLogo(game);
                    return (
                      <button
                        key={game.id}
                        type="button"
                        onClick={() => handleGameSelect(game.id)}
                        className={`flex flex-col items-center justify-center gap-2.5 p-3 rounded-xl border text-center transition-colors ${
                          selected
                            ? 'bg-purple-600/20 border-purple-500 text-white ring-1 ring-purple-500'
                            : 'bg-gray-800 border-gray-700 text-gray-200 hover:border-gray-500'
                        }`}
                      >
                        {logo ? (
                          <div className="h-16 w-full flex items-center justify-center px-2">
                            <img src={logo} alt={game.name} className="max-h-full max-w-full object-contain" />
                          </div>
                        ) : (
                          <div className="h-16 w-full flex items-center justify-center">
                            <Gamepad2 className="w-7 h-7 text-gray-300" />
                          </div>
                        )}
                        <span className="text-sm font-medium leading-tight">
                          {game.name}{game.is_ranked ? ' *' : ''}
                        </span>
                      </button>
                    );
                  })}
                </div>
                <p className="text-xs text-gray-500">{t('onboarding.ranked_note')}</p>
              </div>
            )}

            {/* Step 3: Skill tier per selected game */}
            {currentStep === 3 && (
              <div className="space-y-4">
                <p className="text-gray-300 text-sm mb-4">{t('onboarding.step3_instruction')}</p>
                <div className="space-y-4">
                  {formData.games.map((selected) => {
                    const game = gamesList.find((g) => g.id === selected.game_id);
                    const logo = getGameIcon(game);
                    return (
                      <div key={selected.game_id} className="bg-gray-800 border border-gray-700 rounded-lg p-4">
                        <div className="flex items-center gap-2 mb-3">
                          {logo && (
                            <div className="w-7 h-7 rounded bg-gray-900 border border-gray-700 flex items-center justify-center p-1">
                              <img src={logo} alt={game?.name || ''} className="max-w-full max-h-full object-contain" />
                            </div>
                          )}
                          <p className="text-sm font-medium text-white">{game?.name || `Game ${selected.game_id}`}</p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                          {[1, 2, 3, 4].map((tier) => (
                            <Chip
                              key={tier}
                              variant={selected.skill_tier === tier ? 'primary' : 'outline'}
                              onClick={() => handleSkillTier(selected.game_id, tier)}
                            >
                              {t('filters.tier', { tier })}
                            </Chip>
                          ))}
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>
            )}

            {/* Step 4: Availability */}
            {currentStep === 4 && (
              <div className="space-y-4">
                <p className="text-gray-300 text-sm mb-4">{t('onboarding.step4_instruction')}</p>
                <div className="grid grid-cols-4 sm:grid-cols-7 gap-2">
                  {DAYS.map((day, dayIndex) => (
                    <div key={day} className="flex flex-col items-center gap-1">
                      <p className="text-xs text-gray-400">{day}</p>
                      {TIME_SLOTS.map((slot) => (
                        <button
                          key={slot}
                          onClick={() => handleAvailabilityToggle(dayIndex, slot)}
                          title={slot}
                          className={`w-8 h-8 rounded text-xs ${
                            formData.availability.some((s) => s.day_of_week === dayIndex && s.time_slot === slot)
                              ? 'bg-purple-600 text-white'
                              : 'bg-gray-800 border border-gray-600 text-gray-300 hover:bg-gray-700'
                          }`}
                        >
                          {slot.charAt(0)}
                        </button>
                      ))}
                    </div>
                  ))}
                </div>
              </div>
            )}

            {/* Step 5: Quiz */}
            {currentStep === 5 && (
              <div className="space-y-4">
                <p className="text-gray-300 text-sm mb-2">{t('onboarding.step5_instruction')}</p>
                {quizLoading ? (
                  <div className="flex justify-center py-8">
                    <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
                  </div>
                ) : quizQuestions.length === 0 ? (
                  <p className="text-gray-400 text-sm">{t('onboarding.quiz_placeholder')}</p>
                ) : (
                  <div className="space-y-4 max-h-[50vh] overflow-y-auto pr-1">
                    {quizQuestions.map((q) => (
                      <div key={q.id} className="bg-gray-800 border border-gray-700 rounded-lg p-4 text-left">
                        <p className="text-sm font-medium text-white mb-3">{q.question_text}</p>
                        <div className="flex flex-wrap gap-2">
                          {(q.options || []).map((opt) => (
                            <Chip
                              key={opt.id}
                              variant={formData.quizAnswers[q.id] === opt.id ? 'primary' : 'outline'}
                              onClick={() => handleQuizAnswer(q.id, opt.id)}
                            >
                              {opt.option_text}
                            </Chip>
                          ))}
                        </div>
                      </div>
                    ))}
                  </div>
                )}
                <p className="text-xs text-gray-500 mt-3">{t('onboarding.quiz_private_note')}</p>
              </div>
            )}

            {/* Step 6: Avatar & Username */}
            {currentStep === 6 && (
              <div className="space-y-6">
                <div>
                  <label className="block text-sm font-medium text-gray-300 mb-2">{t('onboarding.username_label')}</label>
                  <input
                    type="text"
                    value={formData.username}
                    onChange={(e) => setFormData({ ...formData, username: e.target.value })}
                    placeholder="gamer_tag"
                    className="w-full px-4 py-3 rounded-lg bg-gray-800 border border-gray-600 text-white focus:outline-none focus:ring-2 focus:ring-purple-500"
                    maxLength={32}
                  />
                </div>
                <div>
                  <p className="text-sm font-medium text-gray-300 mb-3">{t('onboarding.avatar_label')}</p>
                  <div className="grid grid-cols-4 sm:grid-cols-7 gap-2 sm:gap-3">
                    {AVATARS.map((avatar) => {
                      const selected = formData.avatar_type === avatar.key;
                      return (
                        <button
                          key={avatar.key}
                          type="button"
                          onClick={() => setFormData({ ...formData, avatar_type: avatar.key })}
                          className={`group flex flex-col items-center gap-1.5 sm:gap-2 p-1.5 sm:p-2 rounded-xl border transition-colors min-w-0 ${
                            selected
                              ? 'border-purple-500 bg-purple-600/10 ring-1 ring-purple-500'
                              : 'border-gray-700 bg-gray-800 hover:border-gray-500'
                          }`}
                          aria-label={avatar.label}
                          aria-pressed={selected}
                        >
                          <img src={avatar.src} alt={avatar.label} className="w-11 h-11 sm:w-14 sm:h-14 rounded-full object-cover" />
                          <span className={`text-[10px] sm:text-[11px] leading-tight text-center break-words max-w-full ${selected ? 'text-purple-300' : 'text-gray-400'}`}>{avatar.label}</span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>
            )}

            <div className="flex flex-wrap justify-between gap-3 mt-8 pt-6 border-t border-gray-700">
              {currentStep > 1 ? (
                <Button type="button" variant="outline" onClick={() => setCurrentStep(currentStep - 1)}>
                  <ArrowLeft className="w-4 h-4 mr-2" /> {t('onboarding.back')}
                </Button>
              ) : <span />}
              <Button type="button" variant="primary" onClick={handleSave} disabled={loading || !canProceed()}>
                {loading ? 'Saving...' : currentStep === STEPS.length ? t('onboarding.finish') : <span className="flex items-center">{t('onboarding.next')} <ArrowRight className="w-4 h-4 ml-2" /></span>}
              </Button>
            </div>
          </Card>

          <p className="text-center text-sm text-gray-500 mt-6">
            {t('onboarding.skip_note')}
          </p>
        </div>
      </div>
    </div>
  );
}
