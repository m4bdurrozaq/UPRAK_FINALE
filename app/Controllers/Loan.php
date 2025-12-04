<?php
namespace App\Controllers;

use App\Models\LoanModel;
use App\Models\BookModel;
use App\Models\UserModel;
use App\Models\DetailPinjamModel;
use CodeIgniter\API\ResponseTrait;

class Loan extends BaseController
{
    use ResponseTrait;

    public function __construct()
    {
        helper(['form', 'url']);

        // Tambahkan header untuk CORS
        header('Access-Control-Allow-Origin: http://localhost:3000');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');

        // Handle preflight request
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            header('HTTP/1.1 200 OK');
            exit();
        }
    }

    public function index()
    {
        $model = new LoanModel();
        $loans = $model->getLoans();

        $detailModel = new DetailPinjamModel();
        $bookModel = new BookModel();

        $result = [];
        foreach ($loans as $loan) {
            $detail = $detailModel->where('id_peminjaman', $loan['id'])->first();
            $nama_buku = 'Buku tidak ditemukan';
            $jumlah_pinjam = 0;
            $status = 'Status tidak ditemukan';
            if ($detail) {
                $book = $bookModel->find($detail['id_buku']);
                if ($book) {
                    $nama_buku = $book['judul_buku'];
                }
                $jumlah_pinjam = $detail['jumlah_pinjam'];
                $status = $detail['status'] ?? 'Status tidak ditemukan';
            }

            $result[] = [
                'id' => $loan['id'],
                'nama_buku' => $nama_buku,
                'nama_user' => $loan['nama_user'] ?? 'User tidak ditemukan',
                'status' => $status,
                'tanggal_pinjam' => $loan['tanggal_pinjam'],
                'tanggal_kembali' => $loan['tanggal_kembali'],
                'jumlah_pinjam' => $jumlah_pinjam,
                'created_at' => $loan['created_at']
            ];
        }

        return $this->respond([
            'status' => 'success',
            'data' => $result
        ]);
    }

    public function show($id = null)
    {
        $model = new LoanModel();
        $loan = $model->getLoan($id);

        if ($loan) {
            $detailModel = new DetailPinjamModel();
            $bookModel = new BookModel();

            $detail = $detailModel->where('id_peminjaman', $loan['id'])->first();
            $nama_buku = 'Buku tidak ditemukan';
            $jumlah_pinjam = 0;
            $status = 'Status tidak ditemukan';
            if ($detail) {
                $book = $bookModel->find($detail['id_buku']);
                if ($book) {
                    $nama_buku = $book['judul_buku'];
                }
                $jumlah_pinjam = $detail['jumlah_pinjam'];
                $status = $detail['status'] ?? 'Status tidak ditemukan';
            }

            $result = [
                'id' => $loan['id'],
                'nama_buku' => $nama_buku,
                'nama_user' => $loan['nama_user'] ?? 'User tidak ditemukan',
                'status' => $status,
                'tanggal_pinjam' => $loan['tanggal_pinjam'],
                'tanggal_kembali' => $loan['tanggal_kembali'],
                'jumlah_pinjam' => $jumlah_pinjam,
                'created_at' => $loan['created_at']
            ];

            return $this->respond([
                'status' => 'success',
                'data' => $result
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Data peminjaman tidak ditemukan'
        ], 404);
    }

    public function create()
    {
        $session = session();
        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        // Cari ID buku berdasarkan judul
        $bookModel = new BookModel();
        $book = $bookModel->where('judul_buku', $this->request->getVar('nama_buku'))->first();
        if (!$book) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Buku tidak ditemukan'
            ], 400);
        }

        // Cari ID user berdasarkan username
        $userModel = new UserModel();
        $user = $userModel->where('username', $this->request->getVar('nama_user'))->first();
        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], 400);
        }

        $model = new LoanModel();
        $dataLoan = [
            'id_user' => $user['id'],
            'tanggal_pinjam' => $this->request->getVar('tanggal_pinjam'),
            'tanggal_kembali' => $this->request->getVar('tanggal_kembali'),
            'created_by' => $session->get('user_id')
        ];

        if ($model->save($dataLoan)) {
            $loanId = $model->getInsertID();

            $detailModel = new DetailPinjamModel();
            $dataDetail = [
                'id_peminjaman' => $loanId,
                'id_buku' => $book['id'],
                'jumlah_pinjam' => $this->request->getVar('jumlah_pinjam'),
                'status' => $this->request->getVar('status')
            ];

            if ($detailModel->save($dataDetail)) {
                return $this->respond([
                    'status' => 'success',
                    'message' => 'Data peminjaman berhasil ditambahkan',
                    'data' => $dataLoan
                ]);
            } else {
                // Jika detail gagal, hapus loan
                $model->delete($loanId);
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Gagal menambahkan detail peminjaman'
                ], 400);
            }
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menambahkan data peminjaman'
        ], 400);
    }

    public function update($id = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        // Cari ID buku berdasarkan judul
        $bookModel = new BookModel();
        $book = $bookModel->where('judul_buku', $this->request->getVar('nama_buku'))->first();
        if (!$book) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Buku tidak ditemukan'
            ], 400);
        }

        // Cari ID user berdasarkan username
        $userModel = new UserModel();
        $user = $userModel->where('username', $this->request->getVar('nama_user'))->first();
        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], 400);
        }

        $model = new LoanModel();
        $dataLoan = [
            'id_user' => $user['id'],
            'tanggal_pinjam' => $this->request->getVar('tanggal_pinjam'),
            'tanggal_kembali' => $this->request->getVar('tanggal_kembali')
        ];

        if ($model->update($id, $dataLoan)) {
            $detailModel = new DetailPinjamModel();
            $dataDetail = [
                'id_buku' => $book['id'],
                'jumlah_pinjam' => $this->request->getVar('jumlah_pinjam'),
                'status' => $this->request->getVar('status')
            ];

            if ($detailModel->where('id_peminjaman', $id)->set($dataDetail)->update()) {
                return $this->respond([
                    'status' => 'success',
                    'message' => 'Data peminjaman berhasil diupdate'
                ]);
            } else {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Gagal mengupdate detail peminjaman'
                ], 400);
            }
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal mengupdate data peminjaman'
        ], 400);
    }

    public function delete($id = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new LoanModel();
        if ($model->delete($id)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Data peminjaman berhasil dihapus'
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menghapus data peminjaman'
        ], 400);
    }
}