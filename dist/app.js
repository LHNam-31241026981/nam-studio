import { buildBlueprint } from './blueprint.mjs?v=phong-20261126';
const status = document.querySelector('#status');
const detail = document.querySelector('#detail');
const retry = document.querySelector('#retry');
retry.addEventListener('click', () => location.reload());
const bytes = async (path) => {
  const response = await fetch(path);
  if (!response.ok) throw new Error(`Không tải được dữ liệu cửa hàng (${response.status}).`);
  return new Uint8Array(await response.arrayBuffer());
};
async function openStore() {
  try {
    const [{ startPlaygroundWeb }, plugin, assets, coreLanguage, pluginLanguage, recommender] = await Promise.all([
      import('https://playground.wordpress.net/client/index.js'),
      bytes('/assets/woocommerce.11.3.1.zip'),
      bytes('/assets/nam-studio-assets.zip?v=b6267e20'),
      bytes('/assets/wordpress-vi.zip'),
      bytes('/assets/woocommerce-vi.zip'),
      bytes('/assets/nam-view-recommender.1.1.0.zip'),
    ]);
    status.textContent = 'Đang khởi động WordPress và chuẩn bị 12 sản phẩm…';
    const iframe = document.querySelector('#store');
    const client = await startPlaygroundWeb({
      iframe,
      remoteUrl: 'https://playground.wordpress.net/remote.html',
      blueprint: buildBlueprint(plugin, assets, coreLanguage, pluginLanguage, recommender),
    });
    await client.isReady();
    iframe.hidden = false;
    document.querySelector('#loading').remove();
    document.title = 'NAM Studio | Trang phục cơ bản';
  } catch (error) {
    console.error('NAM Studio startup failed', error);
    status.textContent = 'Chưa mở được cửa hàng.';
    detail.textContent = error?.message || 'Hãy kiểm tra kết nối mạng rồi thử lại.';
    retry.style.display = 'inline-block';
    document.querySelector('.bar').style.animation = 'none';
  }
}
openStore();
