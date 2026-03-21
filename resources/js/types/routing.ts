import type { RouteDefinition } from '@/wayfinder';

export type SupportedRouteMethod =
    | 'delete'
    | 'get'
    | 'head'
    | 'options'
    | 'patch'
    | 'post'
    | 'put';

export type WayfinderRequestTarget =
    | string
    | RouteDefinition<SupportedRouteMethod>;
