-- Milestone 1: Seed six playstyle quiz questions with four options each
-- Translated into English, French, and Arabic (Darija is matching-only, not interface)

-- ============ ENGLISH ============

INSERT IGNORE INTO quiz_questions (id, language_code, question_text, order_index) VALUES
(1, 'en', 'You are about to start a match and a teammate keeps giving unsolicited advice. How do you respond?', 1),
(2, 'en', 'Your team is losing and morale is low. What do you do?', 2),
(3, 'en', 'A teammate makes a critical mistake that costs the round. How do you react?', 3),
(4, 'en', 'You are asked to play a role you are not comfortable with. How do you handle it?', 4),
(5, 'en', 'After a loss, a teammate blames others in chat. What is your response?', 5),
(6, 'en', 'You notice a new player struggling to keep up. How do you help?', 6);

-- Question 1 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(1, 'en', 'Thank them and try their suggestion', 75, 1),
(1, 'en', 'Politely say you prefer to focus on your own play', 50, 2),
(1, 'en', 'Ignore them and keep playing', 25, 3),
(1, 'en', 'Tell them to stop backseat gaming', 10, 4);

-- Question 2 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(2, 'en', 'Encourage the team and suggest a new strategy', 90, 1),
(2, 'en', 'Stay calm and keep playing your best', 60, 2),
(2, 'en', 'Play quietly and hope for the best', 30, 3),
(2, 'en', 'Point out everyone else mistakes', 10, 4);

-- Question 3 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(3, 'en', 'Say it happens and encourage them', 85, 1),
(3, 'en', 'Stay silent and move on', 55, 2),
(3, 'en', 'Point out the mistake briefly', 30, 3),
(3, 'en', 'Blame them for the loss', 5, 4);

-- Question 4 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(4, 'en', 'Ask for a quick explanation and try it', 80, 1),
(4, 'en', 'Say you will do your best and adapt', 55, 2),
(4, 'en', 'Ask someone else to swap with you', 35, 3),
(4, 'en', 'Refuse and play your main role anyway', 10, 4);

-- Question 5 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(5, 'en', 'Defend the others and suggest focusing on the game', 85, 1),
(5, 'en', 'Stay out of it and keep playing', 50, 2),
(5, 'en', 'Agree with the blamer', 20, 3),
(5, 'en', 'Start your own blame chain', 5, 4);

-- Question 6 options (EN)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(6, 'en', 'Give them tips and play with them', 90, 1),
(6, 'en', 'Offer brief encouragement', 60, 2),
(6, 'en', 'Ignore them and focus on your game', 30, 3),
(6, 'en', 'Tell them to stick to easier content', 10, 4);

-- ============ FRENCH ============

INSERT IGNORE INTO quiz_questions (id, language_code, question_text, order_index) VALUES
(7, 'fr', 'Vous êtes sur le point de commencer une partie et un coéquipier donne des conseils non sollicités. Comment réagissez-vous ?', 1),
(8, 'fr', 'Votre équipe perd et le moral est bas. Que faites-vous ?', 2),
(9, 'fr', 'Un coéquipier commet une erreur critique qui coûte la manche. Comment réagissez-vous ?', 3),
(10, 'fr', 'On vous demande de jouer un rôle avec lequel vous n\'êtes pas à l\'aise. Comment gérez-vous la situation ?', 4),
(11, 'fr', 'Après une défaite, un coéquipier blame les autres dans le chat. Quelle est votre réponse ?', 5),
(12, 'fr', 'Vous remarquez un nouveau joueur qui a du mal à suivre. Comment l\'aidez-vous ?', 6);

-- Question 1 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(7, 'fr', 'Les remercier et essayer leur suggestion', 75, 1),
(7, 'fr', 'Dire poliment que vous préférez vous concentrer sur votre propre jeu', 50, 2),
(7, 'fr', 'Les ignorer et continuer à jouer', 25, 3),
(7, 'fr', 'Leur dire d\'arrêter de donner des conseils non sollicités', 10, 4);

-- Question 2 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(8, 'fr', 'Encourager l\'équipe et suggérer une nouvelle stratégie', 90, 1),
(8, 'fr', 'Rester calme et continuer à jouer votre meilleur niveau', 60, 2),
(8, 'fr', 'Jouer tranquillement et espérer le meilleur', 30, 3),
(8, 'fr', 'Signaler les erreurs des autres', 10, 4);

-- Question 3 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(9, 'fr', 'Dire que ça arrive et les encourager', 85, 1),
(9, 'fr', 'Rester silencieux et passer à autre chose', 55, 2),
(9, 'fr', 'Souligner brièvement l\'erreur', 30, 3),
(9, 'fr', 'Les blâmer pour la défaite', 5, 4);

-- Question 4 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(10, 'fr', 'Demander une brève explication et essayer', 80, 1),
(10, 'fr', 'Dire que vous ferez de votre mieux et vous adapterez', 55, 2),
(10, 'fr', 'Demander à quelqu\'un d\'autre d\'échanger avec vous', 35, 3),
(10, 'fr', 'Refuser et jouer votre rôle principal quand même', 10, 4);

-- Question 5 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(11, 'fr', 'Défendre les autres et suggérer de se concentrer sur le jeu', 85, 1),
(11, 'fr', 'Ne pas s\'en mêler et continuer à jouer', 50, 2),
(11, 'fr', 'Être d\'accord avec celui qui blâme', 20, 3),
(11, 'fr', 'Commencer votre propre chaîne de blâme', 5, 4);

-- Question 6 options (FR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(12, 'fr', 'Leur donner des conseils et jouer avec eux', 90, 1),
(12, 'fr', 'Offrir un bref encouragement', 60, 2),
(12, 'fr', 'Les ignorer et vous concentrer sur votre jeu', 30, 3),
(12, 'fr', 'Leur dire de se concentrer sur du contenu plus facile', 10, 4);

-- ============ ARABIC ============

INSERT IGNORE INTO quiz_questions (id, language_code, question_text, order_index) VALUES
(13, 'ar', 'أنت على وشك بدء المباراة وزميل في الفريق يقدم نصائح غير مطلوبة. كيف تستجيب؟', 1),
(14, 'ar', 'فريقك يخسر والثن المعنويات منخفضة. ماذا تفعل؟', 2),
(15, 'ar', 'يقوم زميل في الفريق بخطأ حاسم يكلف الجولة. كيف تتفاعل؟', 3),
(16, 'ar', 'يطلب منك لعب دور لا تشعر بالراحة معه. كيف تتعامل مع الأمر؟', 4),
(17, 'ar', 'بعد الخسارة، يلوم زميل في الفريق الآخرين في الدردشة. ما ردة فعلك؟', 5),
(18, 'ar', 'تلاحظ لاعبًا جديدًا يعاني لمواكبة الإيقاع. كيف تساعده؟', 6);

-- Question 1 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(13, 'ar', 'شكرهم وجرب اقتراحهم', 75, 1),
(13, 'ar', 'اذكر بلطف أنك تفضل التركيز على لعبك الخاص', 50, 2),
(13, 'ar', 'تجاهلهم واستمر في اللعب', 25, 3),
(13, 'ar', 'قل لهم التوقف عن إعطاء النصائح غير المطلوبة', 10, 4);

-- Question 2 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(14, 'ar', 'شجع فريقك واقترح استراتيجية جديدة', 90, 1),
(14, 'ar', 'ابق هادئًا واستمر في لعب أفضل ما لديك', 60, 2),
(14, 'ar', 'اللعب بهدوء وانتظار الأفضل', 30, 3),
(14, 'ar', 'أشر إلى أخطاء الجميع', 10, 4);

-- Question 3 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(15, 'ar', 'قل إن هذه الأمور تحدث وشجعهم', 85, 1),
(15, 'ar', 'ابق صامتًا وانتقل إلى ما بعد ذلك', 55, 2),
(15, 'ar', 'أشر إلى الخطأ بإيجاز', 30, 3),
(15, 'ar', 'لومهم على الخسارة', 5, 4);

-- Question 4 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(16, 'ar', 'اطلب شرحًا قصيرًا وجرب', 80, 1),
(16, 'ar', 'قل إنك ستفعل أقصى ما في وسعك وستتكيّف', 55, 2),
(16, 'ar', 'اطلب من شخص آخر المبادلة معك', 35, 3),
(16, 'ar', 'ارفض ولعب دورك الأساسي على أي حال', 10, 4);

-- Question 5 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(17, 'ar', 'ادافع عن الآخرين واقترح التركيز على اللعبة', 85, 1),
(17, 'ar', 'لا تتدخل واستمر في اللعب', 50, 2),
(17, 'ar', 'اتفق مع الشخص الذي يلوم', 20, 3),
(17, 'ar', 'ابدأ سلسلة لوم خاصة بك', 5, 4);

-- Question 6 options (AR)
INSERT IGNORE INTO quiz_options (question_id, language_code, option_text, score_value, order_index) VALUES
(18, 'ar', 'اعطهم نصائح وعب معهم', 90, 1),
(18, 'ar', 'قدم تشجيعًا موجزًا', 60, 2),
(18, 'ar', 'تجاهلهم وركز على لعبك', 30, 3),
(18, 'ar', 'قل لهم الالتزام بمحتوى أسهل', 10, 4);