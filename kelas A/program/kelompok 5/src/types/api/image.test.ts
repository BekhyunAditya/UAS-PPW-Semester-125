import { describe, expect, it } from "vitest";

import { imageUrlSchema, isInternalImageUrl } from "./image";

describe("imageUrlSchema", () => {
  const skema = imageUrlSchema("logoUrl");

  it.each([
    "https://cdn.example.com/logo.png",
    "http://example.com/a.webp",
    "/api/v1/classes/class-1/theme/logo?v=1733990000000",
    "/api/v1/posters/0b7c-uuid/image",
  ])("menerima %s", (nilai) => {
    expect(skema.safeParse(nilai).success).toBe(true);
  });

  it.each([
    "javascript:alert(1)",
    "data:image/png;base64,AAAA",
    "//evil.example.com/a.png",
    "/dashboard",
    "/api/v1/../admin",
    "/api/v1/posters/1/image?v=1&x=2",
    "logo.png",
  ])("menolak %s", (nilai) => {
    expect(skema.safeParse(nilai).success).toBe(false);
  });
});

describe("isInternalImageUrl", () => {
  it("mencocokkan path tanpa memedulikan ?v=", () => {
    const path = "/api/v1/classes/c1/theme/logo";
    expect(isInternalImageUrl(`${path}?v=9`, path)).toBe(true);
    expect(isInternalImageUrl(path, path)).toBe(true);
    expect(isInternalImageUrl("/api/v1/classes/c2/theme/logo?v=9", path)).toBe(false);
    expect(isInternalImageUrl(`https://klass.my.id${path}`, path)).toBe(false);
    expect(isInternalImageUrl(null, path)).toBe(false);
  });
});
