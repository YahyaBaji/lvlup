import { Link } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';

const CONTENT = {
  terms: {
    title: 'Terms of Service',
    body: 'By using LvlUp you agree to be respectful to other players, never share contact details without consent, and follow our safety rules. You must be at least 13 years old to use the service.',
  },
  privacy: {
    title: 'Privacy Notice',
    body: 'LvlUp stores the account and matching information you provide (email, languages, games, availability and quiz answers) to suggest compatible teammates. Your contact details are never shared unless you both opt in.',
  },
  safety: {
    title: 'Safety Rules',
    body: 'Keep conversations on-platform. Do not share phone numbers, social handles or links. Report harassment or inappropriate behavior and block users who make you uncomfortable.',
  },
};

export default function Legal({ page = 'terms' }) {
  const content = CONTENT[page] || CONTENT.terms;
  return (
    <div className="text-white py-2 sm:py-6">
      <div className="max-w-2xl mx-auto">
        <Link to="/" className="inline-flex items-center gap-2 text-sm text-purple-400 hover:text-purple-300 mb-6">
          <ArrowLeft className="w-4 h-4" /> Back
        </Link>
        <h1 className="text-2xl font-bold mb-4">{content.title}</h1>
        <p className="text-gray-300 leading-relaxed">{content.body}</p>
      </div>
    </div>
  );
}
