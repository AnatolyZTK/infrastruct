/**
 * Контракт REST API бэкенда (Slim).
 * Пути совпадают с php-app/src/modules/…/routes.php
 */
export const API_PREFIX = '/api' as const;

/** Пути относительно origin (без хоста). */
export const endpoints = {
	login: `${API_PREFIX}/auth/login`,
	contacts: `${API_PREFIX}/contacts`,
	messages: `${API_PREFIX}/messages`
} as const;

/** POST /api/auth/login — тело запроса (бэк также принимает поле username вместо email). */
export type LoginRequest = {
	email: string;
	password: string;
};

/** POST /api/auth/login — ответ 200 */
export type LoginResponse = {
	token: string;
	user: {
		id: number;
		email: string;
		displayName: string;
	};
};

/** GET /api/contacts — ответ 200 */
export type ContactsResponse = {
	contacts: ContactDto[];
};

export type ContactDto = {
	id: number;
	username: string;
	onlineStatus: string;
};

/** GET /api/messages?peerId=&since= — query (бэк понимает и userId вместо peerId) */
export type MessagesQuery = {
	peerId: number;
	since: number;
};

/** GET /api/messages — ответ 200 */
export type MessagesResponse = {
	messages: MessageDto[];
};

/** POST /api/messages — тело */
export type SendMessageRequest = {
	receiver_id: number;
	content: string;
};

/** POST /api/messages — ответ 201 (плоский объект сообщения) */
export type SendMessageResponse = MessageDto;

export type MessageDto = {
	id: number | null;
	sender_id: number;
	receiver_id: number;
	content: string;
	created_at: number;
};

/** Общий формат ошибок JSON с бэка */
export type ApiErrorBody = {
	error: string;
};
