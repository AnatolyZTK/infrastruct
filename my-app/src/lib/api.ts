export { API_PREFIX, endpoints } from '$lib/api-contract';
import {
	endpoints,
	type ContactDto,
	type LoginResponse,
	type MessageDto,
	type MessagesQuery
} from '$lib/api-contract';

const TIMEOUT_MS = 30000;

export type AuthUser = LoginResponse['user'];
export type Contact = ContactDto;
export type ChatMessage = MessageDto & { delivered?: boolean; localId?: string };

export class ApiError extends Error {
	constructor(
		public readonly status: number,
		message: string,
		public readonly body?: unknown
	) {
		super(message);
		this.name = 'ApiError';
	}
}

function authHeaders(): HeadersInit {
	if (typeof localStorage === 'undefined') return {};
	const raw = localStorage.getItem('auth');
	if (!raw) return {};
	try {
		const { token } = JSON.parse(raw) as { token?: string };
		if (!token) return {};
		return { Authorization: `Bearer ${token}` };
	} catch {
		return {};
	}
}

const fetchWithTimeout = async (input: RequestInfo, init: RequestInit = {}) => {
	const controller = new AbortController();
	const timeout = setTimeout(() => controller.abort(), TIMEOUT_MS);
	try {
		return await fetch(input, { ...init, signal: controller.signal, cache: 'no-store' });
	} finally {
		clearTimeout(timeout);
	}
};

async function parseJsonOrThrow(res: Response): Promise<unknown> {
	const text = await res.text();
	if (!text) return null;
	try {
		return JSON.parse(text);
	} catch {
		throw new ApiError(res.status, 'Некорректный JSON от сервера', text);
	}
}

/** Логин без токена */
export async function login(email: string, password: string): Promise<LoginResponse> {
	const res = await fetchWithTimeout(endpoints.login, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
		body: JSON.stringify({ email, password })
	});
	const data = await parseJsonOrThrow(res);
	if (!res.ok) {
		throw new ApiError(res.status, (data as { error?: string })?.error ?? 'auth failed', data);
	}
	return data as LoginResponse;
}

export async function getContacts(): Promise<Contact[]> {
	const res = await fetchWithTimeout(endpoints.contacts, {
		headers: { Accept: 'application/json', ...authHeaders() }
	});
	const data = await parseJsonOrThrow(res);
	if (res.status === 401) throw new ApiError(401, 'Unauthorized', data);
	if (!res.ok) {
		throw new ApiError(res.status, (data as { error?: string })?.error ?? 'contacts fetch failed', data);
	}
	return (data as { contacts?: Contact[] }).contacts ?? [];
}

export async function fetchMessages(peerId: number, since: number): Promise<ChatMessage[]> {
	const q: MessagesQuery = { peerId, since };
	const url = `${endpoints.messages}?${new URLSearchParams({
		peerId: String(q.peerId),
		since: String(q.since)
	})}`;
	const res = await fetchWithTimeout(url, {
		headers: { Accept: 'application/json', ...authHeaders() }
	});
	const data = await parseJsonOrThrow(res);
	if (res.status === 401) throw new ApiError(401, 'Unauthorized', data);
	if (!res.ok) {
		throw new ApiError(res.status, (data as { error?: string })?.error ?? 'fetch failed', data);
	}
	return (data as { messages?: ChatMessage[] }).messages ?? [];
}

export async function sendMessage(
	message: Pick<ChatMessage, 'receiver_id' | 'content'>
): Promise<ChatMessage> {
	const res = await fetchWithTimeout(endpoints.messages, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...authHeaders() },
		body: JSON.stringify({
			receiver_id: message.receiver_id,
			content: message.content
		})
	});
	const data = await parseJsonOrThrow(res);
	if (res.status === 401) throw new ApiError(401, 'Unauthorized', data);
	if (!res.ok) {
		throw new ApiError(res.status, (data as { error?: string })?.error ?? 'send failed', data);
	}
	return data as ChatMessage;
}
