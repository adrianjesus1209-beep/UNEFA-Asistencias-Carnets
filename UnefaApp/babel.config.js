// Configura babel-preset-expo con jsxImportSource nativewind y caché de API activado.
module.exports = function (api) {
  api.cache(true);
  return {
    presets: [
      ["babel-preset-expo", { jsxImportSource: "nativewind" }],
    ],
  };
};