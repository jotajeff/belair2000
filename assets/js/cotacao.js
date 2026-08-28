(function (window) {
  'use strict';

  var STORAGE_KEY = 'belair-orcamento';

  function read() {
    try {
      var items = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '[]');
      return Array.isArray(items) ? items : [];
    } catch (error) {
      return [];
    }
  }

  function write(items) {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    window.dispatchEvent(new CustomEvent('belair:orcamento-alterado', { detail: items }));
    return items;
  }

  function normalize(product) {
    return {
      id: String(product.id),
      numero_belair: product.numero_belair || '',
      descricao: product.descricao || 'Produto Belair',
      aplicacao: product.aplicacao || 'Aplicação não informada',
      montadora: product.montadora || '',
      sessao_nome: product.sessao_nome || '',
      quantidade: 1
    };
  }

  window.BelairOrcamento = {
    getItems: read,
    add: function (product) {
      if (!product || product.id === undefined || product.id === null) return read();
      var items = read();
      var id = String(product.id);
      var existing = items.find(function (item) { return String(item.id) === id; });
      if (existing) {
        existing.quantidade = Math.min(999, Math.max(1, Number(existing.quantidade) || 1) + 1);
      } else {
        items.push(normalize(product));
      }
      return write(items);
    },
    remove: function (id) {
      return write(read().filter(function (item) { return String(item.id) !== String(id); }));
    },
    clear: function () {
      return write([]);
    },
    updateQuantity: function (id, quantity) {
      var value = Math.min(999, Math.max(1, parseInt(quantity, 10) || 1));
      return write(read().map(function (item) {
        if (String(item.id) === String(id)) item.quantidade = value;
        return item;
      }));
    },
    totalQuantity: function () {
      return read().reduce(function (total, item) { return total + (Number(item.quantidade) || 0); }, 0);
    }
  };
})(window);
